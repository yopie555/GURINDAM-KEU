<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Import\Models\ImportBatch;
use App\Domain\Import\Models\ImportRow;
use App\Domain\Import\Services\ImportService;
use App\Domain\Import\Services\ImportTemplateService;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly ImportService $importService,
        private readonly ImportTemplateService $templateService,
    ) {}

    public function templates(): JsonResponse
    {
        Gate::authorize('viewAny', ImportBatch::class);

        return ApiResponse::success(array_values($this->templateService->definitions()), 'Daftar template impor berhasil diambil');
    }

    public function downloadTemplate(Request $request, string $dataType): BinaryFileResponse
    {
        Gate::authorize('viewAny', ImportBatch::class);

        $format = $request->string('format', 'xlsx')->toString();

        return $this->templateService->downloadTemplate(strtoupper($dataType), $format);
    }

    public function history(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ImportBatch::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $items = ImportBatch::query()
            ->forUser($request->user())
            ->with(['source:id,name', 'fiscalYear:id,year', 'opd:id,code,name', 'uploader:id,name,email'])
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Riwayat batch impor berhasil diambil');
    }

    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:20480'],
            'data_type' => ['required', Rule::in([
                ImportBatch::TYPE_BUDGET,
                ImportBatch::TYPE_REALIZATION,
                ImportBatch::TYPE_REVENUE,
                ImportBatch::TYPE_FINANCING,
            ])],
            'fiscal_year_id' => ['required', 'uuid', 'exists:fiscal_years,id'],
            'source_id' => ['required', 'uuid', 'exists:data_sources,id'],
            'opd_id' => ['nullable', 'uuid', 'exists:opd,id'],
            'budget_version_id' => ['nullable', 'uuid', 'exists:budget_versions,id'],
        ]);

        Gate::authorize('upload', [ImportBatch::class, $data['opd_id'] ?? null]);

        $batch = $this->importService->upload($request->file('file'), $data, $request->user());

        return ApiResponse::success($batch, 'Berkas berhasil diunggah dan diparsing ke staging', 201);
    }

    public function show(ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('view', $importBatch);

        return ApiResponse::success(
            $importBatch->load(['source:id,name', 'fiscalYear:id,year,name', 'opd:id,code,name', 'uploader:id,name', 'approvals.reviewer:id,name']),
            'Detail batch impor berhasil diambil'
        );
    }

    public function saveMapping(Request $request, ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('manage', $importBatch);

        $data = $request->validate([
            'mapping' => ['required', 'array'],
        ]);

        $batch = $this->importService->saveMapping($importBatch, $data['mapping'], $request->user());

        return ApiResponse::success($batch, 'Pemetaan kolom berhasil disimpan');
    }

    public function validateBatch(Request $request, ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('manage', $importBatch);

        $batch = $this->importService->validateBatch($importBatch, $request->user());

        return ApiResponse::success([
            'import_batch_id' => $batch->id,
            'status' => $batch->status,
            'total_rows' => $batch->total_rows,
            'valid_rows' => $batch->valid_rows,
            'warning_rows' => $batch->warning_rows,
            'error_rows' => $batch->error_rows,
            'validated_at' => $batch->validated_at?->toIso8601String(),
        ], 'Validasi batch impor selesai dijalankan');
    }

    public function preview(Request $request, ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('view', $importBatch);

        $perPage = min(max($request->integer('per_page', 50), 1), 100);
        $rows = ImportRow::where('import_batch_id', $importBatch->id)
            ->when($request->filled('status'), fn ($q) => $q->where('validation_status', $request->string('status')))
            ->orderBy('row_number')
            ->paginate($perPage);

        return ApiResponse::success($rows, 'Pratinjau baris impor berhasil diambil');
    }

    public function submit(Request $request, ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('manage', $importBatch);

        $batch = $this->importService->submit($importBatch, $request->user());

        return ApiResponse::success($batch, 'Batch impor berhasil diajukan untuk persetujuan');
    }

    public function approve(Request $request, ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('approve', $importBatch);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = $this->importService->approveAndPost($importBatch, $request->user(), $data['notes'] ?? null);

        return ApiResponse::success($batch, 'Batch impor disetujui dan diposting ke data operasional');
    }

    public function reject(Request $request, ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('approve', $importBatch);

        $data = $request->validate([
            'notes' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $batch = $this->importService->reject($importBatch, $request->user(), $data['notes']);

        return ApiResponse::success($batch, 'Batch impor ditolak');
    }

    public function errors(Request $request, ImportBatch $importBatch): JsonResponse
    {
        Gate::authorize('view', $importBatch);

        $perPage = min(max($request->integer('per_page', 50), 1), 100);
        $rows = ImportRow::where('import_batch_id', $importBatch->id)
            ->whereIn('validation_status', [ImportRow::STATUS_ERROR, ImportRow::STATUS_WARNING])
            ->orderBy('row_number')
            ->paginate($perPage);

        return ApiResponse::success($rows, 'Daftar kesalahan impor berhasil diambil');
    }

    public function downloadErrors(ImportBatch $importBatch): BinaryFileResponse
    {
        Gate::authorize('view', $importBatch);

        $path = $this->importService->exportErrorsCsv($importBatch);

        return response()->download($path, 'import-errors-'.$importBatch->id.'.csv')->deleteFileAfterSend(true);
    }
}
