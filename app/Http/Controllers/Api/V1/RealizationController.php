<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Realization\Models\Realization;
use App\Domain\Realization\Models\RealizationCorrection;
use App\Domain\Realization\Services\RealizationService;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RealizationController extends Controller
{
    public function __construct(
        private readonly RealizationService $realizationService,
        private readonly AnalyticsService $analyticsService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Realization::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $items = Realization::query()
            ->forUser($request->user())
            ->with(['opd:id,code,name', 'fiscalYear:id,year,name', 'source:id,name'])
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->when($request->filled('opd_id'), fn ($q) => $q->where('opd_id', $request->string('opd_id')))
            ->when($request->filled('period_month'), fn ($q) => $q->where('period_month', $request->integer('period_month')))
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar realisasi berhasil diambil');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fiscal_year_id' => ['required', 'uuid', 'exists:fiscal_years,id'],
            'opd_id' => ['required', 'uuid', 'exists:opd,id'],
            'period_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'source_id' => ['nullable', 'uuid', 'exists:data_sources,id'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.account_code_id' => ['required', 'uuid', 'exists:account_codes,id'],
            'details.*.budget_detail_id' => ['nullable', 'uuid', 'exists:budget_details,id'],
            'details.*.amount' => ['required', 'numeric', 'min:0'],
            'details.*.transaction_ref' => ['required', 'string', 'max:120'],
            'details.*.transaction_date' => ['nullable', 'date'],
            'details.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        Gate::authorize('create', [Realization::class, $data['opd_id']]);

        $realization = $this->realizationService->recordRealization($data, $request->user());

        return ApiResponse::success($realization, 'Realisasi berhasil dicatat', 201);
    }

    public function show(Realization $realization): JsonResponse
    {
        Gate::authorize('view', $realization);

        return ApiResponse::success(
            $realization->load(['opd:id,code,name', 'fiscalYear:id,year,name', 'details.accountCode:id,code,name', 'corrections']),
            'Detail realisasi berhasil diambil'
        );
    }

    public function summary(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Realization::class);

        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;
        $periodMonth = $request->filled('period_month') ? $request->integer('period_month') : null;

        return ApiResponse::success(
            $this->analyticsService->getOverview($year, $request->user()->allowedOpdIds(), $opdId, $periodMonth),
            'Ringkasan realisasi berhasil diambil'
        );
    }

    public function monthly(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Realization::class);

        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getMonthlyTrend($year, $request->user()->allowedOpdIds(), $opdId),
            'Tren realisasi bulanan berhasil diambil'
        );
    }

    public function byOpd(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Realization::class);

        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getOpdPerformance($year, $request->user()->allowedOpdIds(), $opdId),
            'Realisasi per OPD berhasil diambil'
        );
    }

    public function byAccount(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Realization::class);

        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getExpenditureBreakdown($year, $request->user()->allowedOpdIds(), $opdId),
            'Realisasi per kode rekening berhasil diambil'
        );
    }

    public function requestCorrection(Request $request, Realization $realization): JsonResponse
    {
        Gate::authorize('requestCorrection', $realization);

        $data = $request->validate([
            'realization_detail_id' => ['required', 'uuid', 'exists:realization_details,id'],
            'corrected_amount' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $correction = $this->realizationService->requestCorrection($realization, $data, $request->user());

        return ApiResponse::success($correction, 'Permintaan koreksi realisasi berhasil diajukan', 201);
    }

    public function reviewCorrection(Request $request, RealizationCorrection $correction): JsonResponse
    {
        Gate::authorize('approveCorrection', $correction->realization);

        $data = $request->validate([
            'approved' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->realizationService->reviewCorrection($correction, (bool) $data['approved'], $request->user(), $data['notes'] ?? null);

        return ApiResponse::success($result, $data['approved'] ? 'Koreksi realisasi disetujui dan diterapkan' : 'Koreksi realisasi ditolak');
    }
}
