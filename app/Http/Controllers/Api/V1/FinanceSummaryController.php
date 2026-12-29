<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Financing\Models\FinancingDetail;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Revenue\Models\RevenueRealization;
use App\Domain\Revenue\Models\RevenueTarget;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function storeRevenueTarget(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fiscal_year_id' => ['required', 'uuid', 'exists:fiscal_years,id'],
            'account_code_id' => ['required', 'uuid', 'exists:account_codes,id'],
            'opd_id' => ['nullable', 'uuid', 'exists:opd,id'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $target = RevenueTarget::updateOrCreate(
            [
                'fiscal_year_id' => $data['fiscal_year_id'],
                'account_code_id' => $data['account_code_id'],
                'opd_id' => $data['opd_id'] ?? null,
            ],
            ['amount' => Money::normalize($data['amount'])]
        );

        AuditLogger::log('REVENUE_TARGET_SAVED', 'RevenueTarget', $target->id, null, $target->toArray(), null, $request->user());
        $this->analyticsService->invalidateCaches();

        return ApiResponse::success($target, 'Target pendapatan berhasil disimpan', 201);
    }

    public function storeRevenueRealization(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fiscal_year_id' => ['required', 'uuid', 'exists:fiscal_years,id'],
            'account_code_id' => ['required', 'uuid', 'exists:account_codes,id'],
            'opd_id' => ['nullable', 'uuid', 'exists:opd,id'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'amount' => ['required', 'numeric', 'min:0'],
            'transaction_ref' => ['required', 'string', 'max:120'],
        ]);

        $fy = FiscalYear::findOrFail($data['fiscal_year_id']);
        $exists = RevenueRealization::where('fiscal_year_id', $fy->id)
            ->where('period_year', $fy->year)
            ->where('period_month', $data['period_month'])
            ->where('account_code_id', $data['account_code_id'])
            ->where('transaction_ref', $data['transaction_ref'])
            ->exists();

        if ($exists) {
            return ApiResponse::error('Duplikasi nomor referensi STS untuk periode dan rekening tersebut.', 422, [
                'transaction_ref' => ['Nomor referensi transaksi sudah terdaftar.'],
            ]);
        }

        $row = RevenueRealization::create([
            'fiscal_year_id' => $fy->id,
            'opd_id' => $data['opd_id'] ?? null,
            'period_year' => $fy->year,
            'period_month' => $data['period_month'],
            'account_code_id' => $data['account_code_id'],
            'amount' => Money::normalize($data['amount']),
            'transaction_ref' => $data['transaction_ref'],
        ]);

        AuditLogger::log('REVENUE_REALIZATION_RECORDED', 'RevenueRealization', $row->id, null, $row->toArray(), null, $request->user());
        $this->analyticsService->invalidateCaches($fy->year);

        return ApiResponse::success($row, 'Realisasi pendapatan berhasil dicatat', 201);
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

    public function storeFinancing(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fiscal_year_id' => ['required', 'uuid', 'exists:fiscal_years,id'],
            'account_code_id' => ['required', 'uuid', 'exists:account_codes,id'],
            'direction' => ['required', Rule::in([FinancingDetail::DIRECTION_RECEIPT, FinancingDetail::DIRECTION_EXPENDITURE])],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'realization_amount' => ['required', 'numeric', 'min:0'],
            'period_month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $item = FinancingDetail::create([
            'fiscal_year_id' => $data['fiscal_year_id'],
            'account_code_id' => $data['account_code_id'],
            'direction' => $data['direction'],
            'budget_amount' => Money::normalize($data['budget_amount']),
            'realization_amount' => Money::normalize($data['realization_amount']),
            'period_month' => $data['period_month'] ?? null,
        ]);

        AuditLogger::log('FINANCING_CREATED', 'FinancingDetail', $item->id, null, $item->toArray(), null, $request->user());
        $this->analyticsService->invalidateCaches();

        return ApiResponse::success($item, 'Data pembiayaan berhasil ditambahkan', 201);
    }

    public function updateFinancing(Request $request, FinancingDetail $financingDetail): JsonResponse
    {
        $data = $request->validate([
            'direction' => ['sometimes', Rule::in([FinancingDetail::DIRECTION_RECEIPT, FinancingDetail::DIRECTION_EXPENDITURE])],
            'budget_amount' => ['sometimes', 'numeric', 'min:0'],
            'realization_amount' => ['sometimes', 'numeric', 'min:0'],
            'period_month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $before = $financingDetail->toArray();
        if (isset($data['budget_amount'])) {
            $data['budget_amount'] = Money::normalize($data['budget_amount']);
        }
        if (isset($data['realization_amount'])) {
            $data['realization_amount'] = Money::normalize($data['realization_amount']);
        }

        $financingDetail->update($data);
        AuditLogger::log('FINANCING_UPDATED', 'FinancingDetail', $financingDetail->id, $before, $financingDetail->toArray(), null, $request->user());
        $this->analyticsService->invalidateCaches();

        return ApiResponse::success($financingDetail, 'Data pembiayaan berhasil diperbarui');
    }
}
