<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Publication\Models\Publication;
use App\Domain\Publication\Services\PublicationService;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PublicationApiController extends Controller
{
    public function __construct(private readonly PublicationService $publicationService) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Publication::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $items = Publication::query()
            ->with(['fiscalYear:id,year,name', 'documents:id,publication_id,title,original_filename,file_size,published_at'])
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('updated_at')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar publikasi berhasil diambil');
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('manage', Publication::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'publication_type' => ['required', Rule::in(['APBD_SUMMARY', 'REALIZATION_REPORT', 'OPD_PERFORMANCE', 'ANNUAL_TRANSPARENCY'])],
            'fiscal_year_id' => ['required', 'uuid', 'exists:fiscal_years,id'],
            'period_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'summary_notes' => ['nullable', 'string'],
            'methodology_notes' => ['nullable', 'string'],
        ]);

        $publication = $this->publicationService->createDraftWithSnapshot($data, $request->user());

        return ApiResponse::success($publication, 'Draft publikasi dan snapshot data berhasil dibuat', 201);
    }

    public function show(Publication $publication): JsonResponse
    {
        Gate::authorize('viewAny', Publication::class);

        return ApiResponse::success($publication->load(['fiscalYear:id,year,name', 'items', 'documents']), 'Detail publikasi berhasil diambil');
    }

    public function refreshSnapshot(Request $request, Publication $publication): JsonResponse
    {
        Gate::authorize('manage', Publication::class);

        $updated = $this->publicationService->refreshDraftSnapshot($publication, $request->user());

        return ApiResponse::success($updated, 'Snapshot draft publikasi berhasil diperbarui');
    }

    public function transition(Request $request, Publication $publication): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                Publication::STATUS_SUBMITTED,
                Publication::STATUS_UNDER_REVIEW,
                Publication::STATUS_APPROVED,
                Publication::STATUS_PUBLISHED,
                Publication::STATUS_REJECTED,
                Publication::STATUS_ARCHIVED,
            ])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === Publication::STATUS_SUBMITTED) {
            Gate::authorize('manage', Publication::class);
        } else {
            Gate::authorize('approve', $publication);
        }

        $updated = $this->publicationService->transition($publication, $data['status'], $request->user(), $data['notes'] ?? null);

        return ApiResponse::success($updated, "Status publikasi diperbarui menjadi {$updated->status}");
    }

    public function uploadDocument(Request $request, Publication $publication): JsonResponse
    {
        Gate::authorize('manage', Publication::class);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,xlsx,csv,docx', 'max:20480'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $doc = $this->publicationService->attachDocument(
            $publication,
            $request->file('file'),
            $data['title'],
            $data['description'] ?? null,
            $request->user()
        );

        return ApiResponse::success($doc, 'Dokumen publik berhasil diunggah', 201);
    }
}
