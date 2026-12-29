<?php

namespace App\Http\Controllers\Public;

use App\Domain\Master\Models\FiscalYear;
use App\Domain\Publication\Models\Publication;
use App\Domain\Publication\Services\PublicationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function __construct(private readonly PublicationService $publicationService) {}

    public function index(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->pluck('year')->values()->all();
        $selectedYear = $request->filled('year') ? $request->integer('year') : ($years[0] ?? 2026);

        $publication = $this->publicationService->getLatestPublished($selectedYear);
        if (! $publication && ! $request->filled('year')) {
            $publication = $this->publicationService->getLatestPublished();
        }

        $items = $publication?->items->keyBy('item_type') ?? collect();

        $publishedReports = Publication::published()
            ->with(['fiscalYear:id,year,name', 'documents:id,publication_id,title,description,original_filename,mime_type,file_size,published_at'])
            ->whereHas('fiscalYear', fn ($q) => $q->where('year', $selectedYear))
            ->orderByDesc('published_at')
            ->limit(12)
            ->get();

        return Inertia::render('Public/Overview', [
            'years' => $years,
            'selectedYear' => $selectedYear,
            'publication' => $publication ? [
                'id' => $publication->id,
                'title' => $publication->title,
                'version' => $publication->version,
                'fiscal_year' => $publication->fiscalYear?->year,
                'period_month' => $publication->period_month,
                'summary_notes' => $publication->summary_notes,
                'methodology_notes' => $publication->methodology_notes,
                'published_at' => $publication->published_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
                'documents' => $publication->documents,
            ] : null,
            'overview' => $items->get('OVERVIEW')?->payload,
            'revenue' => $items->get('REVENUE')?->payload ?? [],
            'expenditure' => $items->get('EXPENDITURE')?->payload ?? [],
            'monthlyTrend' => $items->get('REALIZATION_MONTHLY')?->payload ?? [],
            'opdSummary' => $items->get('OPD_SUMMARY')?->payload ?? [],
            'publishedReports' => $publishedReports,
        ]);
    }
}
