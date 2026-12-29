<?php

namespace App\Domain\Publication\Services;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Publication\Models\Publication;
use App\Domain\Publication\Models\PublicationItem;
use App\Domain\Publication\Models\PublicDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicationService
{
    public function __construct(private readonly AnalyticsService $analyticsService) {}

    public function createDraftWithSnapshot(array $data, User $actor): Publication
    {
        return DB::transaction(function () use ($data, $actor) {
            $fiscalYear = FiscalYear::findOrFail($data['fiscal_year_id']);
            $latestVersion = Publication::where('fiscal_year_id', $fiscalYear->id)
                ->where('publication_type', $data['publication_type'])
                ->max('version') ?? 0;

            $publication = Publication::create([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']).'-v'.($latestVersion + 1).'-'.Str::lower(Str::random(6)),
                'publication_type' => $data['publication_type'],
                'fiscal_year_id' => $fiscalYear->id,
                'period_month' => $data['period_month'] ?? null,
                'summary_notes' => $data['summary_notes'] ?? null,
                'methodology_notes' => $data['methodology_notes'] ?? 'Data agregasi resmi berdasarkan anggaran disetujui dan realisasi terverifikasi.',
                'status' => Publication::STATUS_DRAFT,
                'version' => $latestVersion + 1,
            ]);

            $this->captureSnapshotItems($publication, $fiscalYear->year, $data['period_month'] ?? null);

            AuditLogger::log('PUBLICATION_DRAFT_CREATED', 'Publication', $publication->id, null, [
                'title' => $publication->title,
                'version' => $publication->version,
                'fiscal_year' => $fiscalYear->year,
            ], null, $actor);

            return $publication->fresh(['items', 'documents', 'fiscalYear']);
        });
    }

    public function refreshDraftSnapshot(Publication $publication, User $actor): Publication
    {
        if ($publication->isImmutable()) {
            throw ValidationException::withMessages([
                'status' => ['Snapshot publikasi yang sudah terbit atau diarsipkan bersifat immutable dan tidak dapat diubah.'],
            ]);
        }

        return DB::transaction(function () use ($publication, $actor) {
            $publication->load('fiscalYear');
            $publication->items()->delete();
            $this->captureSnapshotItems($publication, $publication->fiscalYear->year, $publication->period_month);

            AuditLogger::log('PUBLICATION_SNAPSHOT_REFRESHED', 'Publication', $publication->id, null, [
                'version' => $publication->version,
            ], null, $actor);

            return $publication->fresh(['items', 'documents', 'fiscalYear']);
        });
    }

    public function transition(Publication $publication, string $targetStatus, User $actor, ?string $notes = null): Publication
    {
        $allowedTransitions = [
            Publication::STATUS_DRAFT => [Publication::STATUS_SUBMITTED],
            Publication::STATUS_REJECTED => [Publication::STATUS_SUBMITTED],
            Publication::STATUS_SUBMITTED => [Publication::STATUS_UNDER_REVIEW, Publication::STATUS_APPROVED, Publication::STATUS_REJECTED],
            Publication::STATUS_UNDER_REVIEW => [Publication::STATUS_APPROVED, Publication::STATUS_REJECTED],
            Publication::STATUS_APPROVED => [Publication::STATUS_PUBLISHED, Publication::STATUS_REJECTED],
            Publication::STATUS_PUBLISHED => [Publication::STATUS_ARCHIVED],
        ];

        $current = $publication->status;
        if (! in_array($targetStatus, $allowedTransitions[$current] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => ["Transisi status publikasi dari {$current} ke {$targetStatus} tidak diizinkan."],
            ]);
        }

        return DB::transaction(function () use ($publication, $current, $targetStatus, $actor, $notes) {
            $updates = ['status' => $targetStatus];
            $now = now('Asia/Jakarta');

            if ($targetStatus === Publication::STATUS_SUBMITTED) {
                $updates['submitted_by'] = $actor->id;
                $updates['submitted_at'] = $now;
                $updates['rejection_notes'] = null;
            } elseif ($targetStatus === Publication::STATUS_APPROVED) {
                $updates['approved_by'] = $actor->id;
                $updates['approved_at'] = $now;
            } elseif ($targetStatus === Publication::STATUS_PUBLISHED) {
                $updates['published_by'] = $actor->id;
                $updates['published_at'] = $now;
                $publication->documents()->whereNull('published_at')->update(['published_at' => $now]);
            } elseif ($targetStatus === Publication::STATUS_REJECTED) {
                $updates['rejection_notes'] = $notes ?? 'Ditolak pada tahap review';
            } elseif ($targetStatus === Publication::STATUS_ARCHIVED) {
                $updates['archived_at'] = $now;
            }

            $publication->update($updates);

            AuditLogger::log('PUBLICATION_STATUS_'.$targetStatus, 'Publication', $publication->id, ['status' => $current], [
                'status' => $targetStatus,
            ], $notes, $actor);

            return $publication->fresh(['items', 'documents', 'fiscalYear']);
        });
    }

    public function attachDocument(Publication $publication, UploadedFile $file, string $title, ?string $description, User $actor): PublicDocument
    {
        if ($publication->isImmutable()) {
            throw ValidationException::withMessages([
                'status' => ['Tidak dapat menambah dokumen ke publikasi yang sudah diterbitkan atau diarsipkan.'],
            ]);
        }

        $path = $file->store('public-documents', 'public');

        $doc = PublicDocument::create([
            'publication_id' => $publication->id,
            'title' => $title,
            'description' => $description,
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
        ]);

        AuditLogger::log('PUBLIC_DOCUMENT_ATTACHED', 'PublicDocument', $doc->id, null, [
            'publication_id' => $publication->id,
            'title' => $title,
        ], null, $actor);

        return $doc;
    }

    public function getLatestPublished(?int $year = null): ?Publication
    {
        $query = Publication::with(['items', 'documents', 'fiscalYear'])
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('version');

        if ($year !== null) {
            $query->whereHas('fiscalYear', fn ($q) => $q->where('year', $year));
        }

        return $query->first();
    }

    public function getPublishedSnapshotItem(?int $year, string $itemType): array
    {
        $publication = $this->getLatestPublished($year);
        if (! $publication) {
            return [
                'publication' => null,
                'data' => null,
            ];
        }

        $item = $publication->items->firstWhere('item_type', $itemType);

        return [
            'publication' => [
                'id' => $publication->id,
                'title' => $publication->title,
                'version' => $publication->version,
                'fiscal_year' => $publication->fiscalYear?->year,
                'period_month' => $publication->period_month,
                'summary_notes' => $publication->summary_notes,
                'methodology_notes' => $publication->methodology_notes,
                'published_at' => $publication->published_at?->toIso8601String(),
                'data_status' => (bool) env('APP_SIMULATION_MODE', true) ? 'SIMULATED' : 'OFFICIAL',
            ],
            'data' => $item?->payload ?? [],
        ];
    }

    private function captureSnapshotItems(Publication $publication, int $year, ?int $periodMonth): void
    {
        $now = now('Asia/Jakarta');

        $snapshots = [
            'OVERVIEW' => $this->analyticsService->getOverview($year, null, null, $periodMonth),
            'REVENUE' => $this->analyticsService->getRevenueBreakdown($year),
            'EXPENDITURE' => $this->analyticsService->getExpenditureBreakdown($year),
            'REALIZATION_MONTHLY' => $this->analyticsService->getMonthlyTrend($year),
            'OPD_SUMMARY' => $this->analyticsService->getOpdPerformance($year),
        ];

        foreach ($snapshots as $type => $payload) {
            PublicationItem::create([
                'publication_id' => $publication->id,
                'item_type' => $type,
                'payload' => $payload,
                'source_reference' => "SNAPSHOT-FY{$year}-V{$publication->version}",
                'created_at' => $now,
            ]);
        }
    }
}
