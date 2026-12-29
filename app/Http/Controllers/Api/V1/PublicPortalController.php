<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Publication\Models\Publication;
use App\Domain\Publication\Models\PublicDocument;
use App\Domain\Publication\Services\PublicationService;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicPortalController extends Controller
{
    public function __construct(private readonly PublicationService $publicationService) {}

    public function overview(Request $request): JsonResponse
    {
        $year = $request->filled('fiscal_year') ? $request->integer('fiscal_year') : null;
        $snapshot = $this->publicationService->getPublishedSnapshotItem($year, 'OVERVIEW');

        return ApiResponse::success($snapshot, 'Ringkasan transparansi publik berhasil diambil');
    }

    public function revenue(Request $request): JsonResponse
    {
        $year = $request->filled('fiscal_year') ? $request->integer('fiscal_year') : null;
        $snapshot = $this->publicationService->getPublishedSnapshotItem($year, 'REVENUE');

        return ApiResponse::success($snapshot, 'Ringkasan pendapatan publik berhasil diambil');
    }

    public function expenditure(Request $request): JsonResponse
    {
        $year = $request->filled('fiscal_year') ? $request->integer('fiscal_year') : null;
        $snapshot = $this->publicationService->getPublishedSnapshotItem($year, 'EXPENDITURE');

        return ApiResponse::success($snapshot, 'Ringkasan belanja publik berhasil diambil');
    }

    public function realization(Request $request): JsonResponse
    {
        $year = $request->filled('fiscal_year') ? $request->integer('fiscal_year') : null;
        $snapshot = $this->publicationService->getPublishedSnapshotItem($year, 'REALIZATION_MONTHLY');

        return ApiResponse::success($snapshot, 'Tren realisasi publik berhasil diambil');
    }

    public function opd(Request $request): JsonResponse
    {
        $year = $request->filled('fiscal_year') ? $request->integer('fiscal_year') : null;
        $snapshot = $this->publicationService->getPublishedSnapshotItem($year, 'OPD_SUMMARY');

        return ApiResponse::success($snapshot, 'Ringkasan OPD publik berhasil diambil');
    }

    public function reports(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $publications = Publication::published()
            ->with(['fiscalYear:id,year,name', 'documents:id,publication_id,title,description,original_filename,mime_type,file_size,published_at'])
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->orderByDesc('published_at')
            ->paginate($perPage);

        return ApiResponse::success($publications, 'Daftar laporan dan dokumen publik berhasil diambil');
    }

    public function downloadReport(string $documentId): StreamedResponse|JsonResponse
    {
        $doc = PublicDocument::with('publication')->find($documentId);

        if (! $doc || $doc->publication?->status !== Publication::STATUS_PUBLISHED) {
            return ApiResponse::error('Dokumen publik tidak ditemukan atau belum diterbitkan.', 404);
        }

        if (! Storage::disk('public')->exists($doc->file_path)) {
            return ApiResponse::error('Berkas dokumen tidak tersedia di penyimpanan.', 404);
        }

        return Storage::disk('public')->download($doc->file_path, $doc->original_filename);
    }
}
