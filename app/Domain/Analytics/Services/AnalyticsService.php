<?php

namespace App\Domain\Analytics\Services;

use App\Domain\Budget\Models\Budget;
use App\Domain\Master\Models\FiscalYear;
use App\Models\SystemSetting;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function refreshMaterializedViews(): string
    {
        $views = [
            'analytics.mv_budget_summary',
            'analytics.mv_realization_monthly',
            'analytics.mv_opd_performance',
            'analytics.mv_revenue_summary',
            'analytics.mv_expenditure_summary',
        ];

        foreach ($views as $view) {
            DB::statement("REFRESH MATERIALIZED VIEW {$view}");
        }

        $timestamp = now('Asia/Jakarta')->toIso8601String();
        SystemSetting::setValue('analytics_last_refreshed_at', ['timestamp' => $timestamp], 'Waktu pembaruan terakhir materialized views');

        $this->invalidateCaches();

        return $timestamp;
    }

    public function invalidateCaches(?int $fiscalYear = null): void
    {
        try {
            $version = (int) Cache::get('analytics_cache_version', 1);
            Cache::forever('analytics_cache_version', $version + 1);
        } catch (\Throwable) {
            // Safe ignore if cache store unavailable
        }
    }

    public function getLastUpdatedAt(): string
    {
        $setting = SystemSetting::getValue('analytics_last_refreshed_at');

        return is_array($setting) && isset($setting['timestamp'])
            ? (string) $setting['timestamp']
            : now('Asia/Jakarta')->toIso8601String();
    }

    private function cacheKey(string $prefix, int $year, ?string $opdId, ?int $month = null, ?string $category = null): string
    {
        $ver = (int) Cache::get('analytics_cache_version', 1);

        return sprintf('analytics:v%d:%s:%d:%s:%s:%s', $ver, $prefix, $year, $opdId ?? 'all', $month ?? 'all', $category ?? 'all');
    }

    public function getOverview(int $year, ?array $allowedOpdIds = null, ?string $filterOpdId = null, ?int $periodMonth = null): array
    {
        $fiscalYear = FiscalYear::where('year', $year)->first();
        if (! $fiscalYear) {
            return $this->emptyOverview($year);
        }

        $scopeOpdIds = $this->resolveOpdFilter($allowedOpdIds, $filterOpdId);
        $cacheKey = $this->cacheKey('overview', $year, $scopeOpdIds ? implode(',', $scopeOpdIds) : 'all', $periodMonth);

        return Cache::remember($cacheKey, 300, function () use ($fiscalYear, $year, $scopeOpdIds, $periodMonth) {
            // Approved current-version budget total (expenditure)
            $budgetQuery = DB::table('budgets as b')
                ->join('budget_versions as bv', 'bv.id', '=', 'b.budget_version_id')
                ->join('budget_details as bd', 'bd.budget_id', '=', 'b.id')
                ->join('account_codes as ac', 'ac.id', '=', 'bd.account_code_id')
                ->where('bv.fiscal_year_id', $fiscalYear->id)
                ->where('bv.is_current', true)
                ->where('b.status', Budget::STATUS_APPROVED)
                ->where('ac.category', 'EXPENDITURE');

            if ($scopeOpdIds !== null) {
                $budgetQuery->whereIn('b.opd_id', $scopeOpdIds);
            }

            $budgetTotal = Money::normalize((string) ($budgetQuery->sum('bd.amount') ?? '0'));

            // Realization total
            $realQuery = DB::table('realizations as r')
                ->join('realization_details as rd', 'rd.realization_id', '=', 'r.id')
                ->join('account_codes as ac', 'ac.id', '=', 'rd.account_code_id')
                ->where('r.fiscal_year_id', $fiscalYear->id)
                ->whereIn('r.status', ['VERIFIED', 'CORRECTED'])
                ->where('ac.category', 'EXPENDITURE');

            if ($scopeOpdIds !== null) {
                $realQuery->whereIn('r.opd_id', $scopeOpdIds);
            }
            if ($periodMonth !== null) {
                $realQuery->where('r.period_month', '<=', $periodMonth);
            }

            $realizationTotal = Money::normalize((string) ($realQuery->sum('rd.amount') ?? '0'));
            $remainingBudget = Money::sub($budgetTotal, $realizationTotal);

            // Revenue target & realization
            $revTargetQuery = DB::table('revenue_targets as rt')
                ->where('rt.fiscal_year_id', $fiscalYear->id);
            if ($scopeOpdIds !== null) {
                $revTargetQuery->whereIn('rt.opd_id', $scopeOpdIds);
            }
            $revenueTarget = Money::normalize((string) ($revTargetQuery->sum('rt.amount') ?? '0'));

            $revRealQuery = DB::table('revenue_realizations as rr')
                ->where('rr.fiscal_year_id', $fiscalYear->id);
            if ($scopeOpdIds !== null) {
                $revRealQuery->whereIn('rr.opd_id', $scopeOpdIds);
            }
            if ($periodMonth !== null) {
                $revRealQuery->where('rr.period_month', '<=', $periodMonth);
            }
            $revenueRealization = Money::normalize((string) ($revRealQuery->sum('rr.amount') ?? '0'));

            // Financing summary (only global or unfiltered)
            $financingReceipt = '0.00';
            $financingExpenditure = '0.00';
            if ($scopeOpdIds === null) {
                $financingReceipt = Money::normalize((string) DB::table('financing_details')
                    ->where('fiscal_year_id', $fiscalYear->id)
                    ->where('direction', 'RECEIPT')
                    ->sum('realization_amount'));
                $financingExpenditure = Money::normalize((string) DB::table('financing_details')
                    ->where('fiscal_year_id', $fiscalYear->id)
                    ->where('direction', 'EXPENDITURE')
                    ->sum('realization_amount'));
            }

            return [
                'fiscal_year' => $year,
                'budget_total' => $budgetTotal,
                'realization_total' => $realizationTotal,
                'remaining_budget' => $remainingBudget,
                'realization_percentage' => Money::percentage($realizationTotal, $budgetTotal),
                'revenue_target' => $revenueTarget,
                'revenue_realization' => $revenueRealization,
                'revenue_percentage' => Money::percentage($revenueRealization, $revenueTarget),
                'financing_receipt' => $financingReceipt,
                'financing_expenditure' => $financingExpenditure,
                'financing_net' => Money::sub($financingReceipt, $financingExpenditure),
                'data_status' => (bool) env('APP_SIMULATION_MODE', true) ? 'SIMULATED' : 'OFFICIAL',
                'last_updated_at' => $this->getLastUpdatedAt(),
            ];
        });
    }

    public function getMonthlyTrend(int $year, ?array $allowedOpdIds = null, ?string $filterOpdId = null): array
    {
        $fiscalYear = FiscalYear::where('year', $year)->first();
        if (! $fiscalYear) {
            return [];
        }

        $scopeOpdIds = $this->resolveOpdFilter($allowedOpdIds, $filterOpdId);

        $expRows = DB::table('realizations as r')
            ->join('realization_details as rd', 'rd.realization_id', '=', 'r.id')
            ->join('account_codes as ac', 'ac.id', '=', 'rd.account_code_id')
            ->where('r.fiscal_year_id', $fiscalYear->id)
            ->whereIn('r.status', ['VERIFIED', 'CORRECTED'])
            ->where('ac.category', 'EXPENDITURE')
            ->when($scopeOpdIds !== null, fn ($q) => $q->whereIn('r.opd_id', $scopeOpdIds))
            ->selectRaw('r.period_month, COALESCE(SUM(rd.amount), 0) as total')
            ->groupBy('r.period_month')
            ->pluck('total', 'period_month');

        $revRows = DB::table('revenue_realizations as rr')
            ->where('rr.fiscal_year_id', $fiscalYear->id)
            ->when($scopeOpdIds !== null, fn ($q) => $q->whereIn('rr.opd_id', $scopeOpdIds))
            ->selectRaw('rr.period_month, COALESCE(SUM(rr.amount), 0) as total')
            ->groupBy('rr.period_month')
            ->pluck('total', 'period_month');

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $cumExp = '0.00';
        $cumRev = '0.00';
        $series = [];

        for ($m = 1; $m <= 12; $m++) {
            $exp = Money::normalize((string) ($expRows[$m] ?? '0'));
            $rev = Money::normalize((string) ($revRows[$m] ?? '0'));
            $cumExp = Money::add($cumExp, $exp);
            $cumRev = Money::add($cumRev, $rev);

            $series[] = [
                'month' => $m,
                'label' => $months[$m - 1],
                'expenditure' => $exp,
                'revenue' => $rev,
                'cumulative_expenditure' => $cumExp,
                'cumulative_revenue' => $cumRev,
            ];
        }

        return $series;
    }

    public function getRevenueBreakdown(int $year, ?array $allowedOpdIds = null, ?string $filterOpdId = null): array
    {
        $fiscalYear = FiscalYear::where('year', $year)->first();
        if (! $fiscalYear) {
            return [];
        }

        $scopeOpdIds = $this->resolveOpdFilter($allowedOpdIds, $filterOpdId);

        $targets = DB::table('revenue_targets as rt')
            ->join('account_codes as ac', 'ac.id', '=', 'rt.account_code_id')
            ->where('rt.fiscal_year_id', $fiscalYear->id)
            ->when($scopeOpdIds !== null, fn ($q) => $q->whereIn('rt.opd_id', $scopeOpdIds))
            ->selectRaw('ac.id, ac.code, ac.name, COALESCE(SUM(rt.amount), 0) as target_amount')
            ->groupBy('ac.id', 'ac.code', 'ac.name')
            ->get()
            ->keyBy('id');

        $reals = DB::table('revenue_realizations as rr')
            ->join('account_codes as ac', 'ac.id', '=', 'rr.account_code_id')
            ->where('rr.fiscal_year_id', $fiscalYear->id)
            ->when($scopeOpdIds !== null, fn ($q) => $q->whereIn('rr.opd_id', $scopeOpdIds))
            ->selectRaw('ac.id, ac.code, ac.name, COALESCE(SUM(rr.amount), 0) as realization_amount')
            ->groupBy('ac.id', 'ac.code', 'ac.name')
            ->get()
            ->keyBy('id');

        $allIds = $targets->keys()->merge($reals->keys())->unique();
        $result = [];

        foreach ($allIds as $id) {
            $t = $targets->get($id);
            $r = $reals->get($id);
            $targetAmt = Money::normalize((string) ($t->target_amount ?? '0'));
            $realAmt = Money::normalize((string) ($r->realization_amount ?? '0'));

            $result[] = [
                'account_code_id' => $id,
                'code' => $t->code ?? $r->code,
                'name' => $t->name ?? $r->name,
                'target_amount' => $targetAmt,
                'realization_amount' => $realAmt,
                'percentage' => Money::percentage($realAmt, $targetAmt),
            ];
        }

        usort($result, fn ($a, $b) => strcmp($a['code'], $b['code']));

        return $result;
    }

    public function getExpenditureBreakdown(int $year, ?array $allowedOpdIds = null, ?string $filterOpdId = null): array
    {
        $fiscalYear = FiscalYear::where('year', $year)->first();
        if (! $fiscalYear) {
            return [];
        }

        $scopeOpdIds = $this->resolveOpdFilter($allowedOpdIds, $filterOpdId);

        $budgets = DB::table('budgets as b')
            ->join('budget_versions as bv', 'bv.id', '=', 'b.budget_version_id')
            ->join('budget_details as bd', 'bd.budget_id', '=', 'b.id')
            ->join('account_codes as ac', 'ac.id', '=', 'bd.account_code_id')
            ->where('bv.fiscal_year_id', $fiscalYear->id)
            ->where('bv.is_current', true)
            ->where('b.status', Budget::STATUS_APPROVED)
            ->where('ac.category', 'EXPENDITURE')
            ->when($scopeOpdIds !== null, fn ($q) => $q->whereIn('b.opd_id', $scopeOpdIds))
            ->selectRaw('ac.id, ac.code, ac.name, COALESCE(SUM(bd.amount), 0) as budget_amount')
            ->groupBy('ac.id', 'ac.code', 'ac.name')
            ->get()
            ->keyBy('id');

        $reals = DB::table('realizations as r')
            ->join('realization_details as rd', 'rd.realization_id', '=', 'r.id')
            ->join('account_codes as ac', 'ac.id', '=', 'rd.account_code_id')
            ->where('r.fiscal_year_id', $fiscalYear->id)
            ->whereIn('r.status', ['VERIFIED', 'CORRECTED'])
            ->where('ac.category', 'EXPENDITURE')
            ->when($scopeOpdIds !== null, fn ($q) => $q->whereIn('r.opd_id', $scopeOpdIds))
            ->selectRaw('ac.id, ac.code, ac.name, COALESCE(SUM(rd.amount), 0) as realization_amount')
            ->groupBy('ac.id', 'ac.code', 'ac.name')
            ->get()
            ->keyBy('id');

        $allIds = $budgets->keys()->merge($reals->keys())->unique();
        $result = [];

        foreach ($allIds as $id) {
            $b = $budgets->get($id);
            $r = $reals->get($id);
            $budgetAmt = Money::normalize((string) ($b->budget_amount ?? '0'));
            $realAmt = Money::normalize((string) ($r->realization_amount ?? '0'));

            $result[] = [
                'account_code_id' => $id,
                'code' => $b->code ?? $r->code,
                'name' => $b->name ?? $r->name,
                'budget_amount' => $budgetAmt,
                'realization_amount' => $realAmt,
                'remaining_amount' => Money::sub($budgetAmt, $realAmt),
                'percentage' => Money::percentage($realAmt, $budgetAmt),
            ];
        }

        usort($result, fn ($a, $b) => strcmp($a['code'], $b['code']));

        return $result;
    }

    public function getOpdPerformance(int $year, ?array $allowedOpdIds = null, ?string $filterOpdId = null): array
    {
        $fiscalYear = FiscalYear::where('year', $year)->first();
        if (! $fiscalYear) {
            return [];
        }

        $scopeOpdIds = $this->resolveOpdFilter($allowedOpdIds, $filterOpdId);

        $opds = DB::table('opd')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->when($scopeOpdIds !== null, fn ($q) => $q->whereIn('id', $scopeOpdIds))
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'short_name']);

        $budgets = DB::table('budgets as b')
            ->join('budget_versions as bv', 'bv.id', '=', 'b.budget_version_id')
            ->join('budget_details as bd', 'bd.budget_id', '=', 'b.id')
            ->where('bv.fiscal_year_id', $fiscalYear->id)
            ->where('bv.is_current', true)
            ->where('b.status', Budget::STATUS_APPROVED)
            ->selectRaw('b.opd_id, COALESCE(SUM(bd.amount), 0) as total')
            ->groupBy('b.opd_id')
            ->pluck('total', 'opd_id');

        $reals = DB::table('realizations as r')
            ->join('realization_details as rd', 'rd.realization_id', '=', 'r.id')
            ->where('r.fiscal_year_id', $fiscalYear->id)
            ->whereIn('r.status', ['VERIFIED', 'CORRECTED'])
            ->selectRaw('r.opd_id, COALESCE(SUM(rd.amount), 0) as total')
            ->groupBy('r.opd_id')
            ->pluck('total', 'opd_id');

        $rows = [];
        foreach ($opds as $opd) {
            $budgetAmt = Money::normalize((string) ($budgets[$opd->id] ?? '0'));
            $realAmt = Money::normalize((string) ($reals[$opd->id] ?? '0'));
            $pct = Money::percentage($realAmt, $budgetAmt);

            $rows[] = [
                'opd_id' => $opd->id,
                'opd_code' => $opd->code,
                'opd_name' => $opd->name,
                'short_name' => $opd->short_name ?? $opd->name,
                'budget_total' => $budgetAmt,
                'realization_total' => $realAmt,
                'remaining_budget' => Money::sub($budgetAmt, $realAmt),
                'realization_percentage' => $pct,
            ];
        }

        usort($rows, fn ($a, $b) => $b['realization_percentage'] <=> $a['realization_percentage']);

        return $rows;
    }

    public function getMultiYearComparison(?array $allowedOpdIds = null): array
    {
        $years = FiscalYear::orderBy('year')->get();
        $result = [];

        foreach ($years as $fy) {
            $ov = $this->getOverview($fy->year, $allowedOpdIds);
            $result[] = [
                'year' => $fy->year,
                'name' => $fy->name,
                'budget_total' => $ov['budget_total'],
                'realization_total' => $ov['realization_total'],
                'realization_percentage' => $ov['realization_percentage'],
                'revenue_target' => $ov['revenue_target'],
                'revenue_realization' => $ov['revenue_realization'],
                'revenue_percentage' => $ov['revenue_percentage'],
            ];
        }

        return $result;
    }

    private function resolveOpdFilter(?array $allowedOpdIds, ?string $filterOpdId): ?array
    {
        if ($allowedOpdIds !== null && $filterOpdId !== null) {
            return in_array($filterOpdId, $allowedOpdIds, true) ? [$filterOpdId] : ['00000000-0000-0000-0000-000000000000'];
        }

        if ($filterOpdId !== null) {
            return [$filterOpdId];
        }

        return $allowedOpdIds;
    }

    private function emptyOverview(int $year): array
    {
        return [
            'fiscal_year' => $year,
            'budget_total' => '0.00',
            'realization_total' => '0.00',
            'remaining_budget' => '0.00',
            'realization_percentage' => 0.0,
            'revenue_target' => '0.00',
            'revenue_realization' => '0.00',
            'revenue_percentage' => 0.0,
            'financing_receipt' => '0.00',
            'financing_expenditure' => '0.00',
            'financing_net' => '0.00',
            'data_status' => (bool) env('APP_SIMULATION_MODE', true) ? 'SIMULATED' : 'OFFICIAL',
            'last_updated_at' => $this->getLastUpdatedAt(),
        ];
    }
}
