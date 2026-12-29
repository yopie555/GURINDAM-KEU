<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Financing\Models\FinancingDetail;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Revenue\Models\RevenueRealization;
use App\Domain\Revenue\Models\RevenueTarget;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceSummaryController extends Controller
{
    public function __construct(private readonly AnalyticsService $analyticsService) {}

    public function revenueTargets(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $allowed = $request->user()->allowedOpdIds();

        $items = RevenueTarget::query()
            ->with(['fiscalYear:id,year', 'accountCode:id,code,name', 'opd:id,code,name'])
            ->when($allowed !== null, fn ($q) => $q->whereIn('opd_id', $allowed))
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->when($request->filled('opd_id'), fn ($q) => $q->where('opd_id', $request->string('opd_id')))
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar target pendapatan berhasil diambil');
    }

    public function revenueRealizations(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $allowed = $request->user()->allowedOpdIds();

        $items = RevenueRealization::query()
            ->with(['fiscalYear:id,year', 'accountCode:id,code,name', 'opd:id,code,name'])
            ->when($allowed !== null, fn ($q) => $q->whereIn('opd_id', $allowed))
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->when($request->filled('opd_id'), fn ($q) => $q->where('opd_id', $request->string('opd_id')))
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar realisasi pendapatan berhasil diambil');
    }

    public function revenueSummary(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getRevenueBreakdown($year, $request->user()->allowedOpdIds(), $opdId),
            'Ringkasan pendapatan berhasil diambil'
        );
    }

    public function expenditureSummary(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getExpenditureBreakdown($year, $request->user()->allowedOpdIds(), $opdId),
            'Ringkasan belanja berhasil diambil'
        );
    }

    public function expenditureByOpd(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getOpdPerformance($year, $request->user()->allowedOpdIds(), $opdId),
            'Belanja per OPD berhasil diambil'
        );
    }

    public function financingSummary(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $fy = FiscalYear::where('year', $year)->first();
        if (! $fy) {
            return ApiResponse::success(['items' => [], 'totals' => []], 'Data pembiayaan kosong');
        }

        $items = FinancingDetail::with('accountCode:id,code,name')
            ->where('fiscal_year_id', $fy->id)
            ->orderBy('direction')
            ->get();

        $receiptBudget = '0.00';
        $receiptReal = '0.00';
        $expBudget = '0.00';
        $expReal = '0.00';

        foreach ($items as $item) {
            if ($item->direction === FinancingDetail::DIRECTION_RECEIPT) {
                $receiptBudget = Money::add($receiptBudget, (string) $item->budget_amount);
                $receiptReal = Money::add($receiptReal, (string) $item->realization_amount);
            } else {
                $expBudget = Money::add($expBudget, (string) $item->budget_amount);
                $expReal = Money::add($expReal, (string) $item->realization_amount);
            }
        }

        return ApiResponse::success([
            'items' => $items,
            'totals' => [
                'receipt_budget' => $receiptBudget,
                'receipt_realization' => $receiptReal,
                'expenditure_budget' => $expBudget,
                'expenditure_realization' => $expReal,
                'net_budget' => Money::sub($receiptBudget, $expBudget),
                'net_realization' => Money::sub($receiptReal, $expReal),
            ],
        ], 'Ringkasan pembiayaan berhasil diambil');
    }
}
