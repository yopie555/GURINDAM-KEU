<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Budget\Services\BudgetService;
use App\Domain\Financing\Models\FinancingDetail;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Import\Models\DataSource;
use App\Domain\Import\Models\ImportBatch;
use App\Domain\Import\Services\ImportTemplateService;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Organization\Models\Opd;
use App\Domain\Organization\Models\Program;
use App\Domain\Publication\Models\Publication;
use App\Domain\Realization\Models\Realization;
use App\Domain\Realization\Models\RealizationCorrection;
use App\Domain\Reporting\Services\ReportService;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService,
        private readonly BudgetService $budgetService,
        private readonly ImportTemplateService $templateService,
        private readonly ReportService $reportService,
    ) {}

    public function dashboard(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name', 'status']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;
        $allowed = $request->user()->allowedOpdIds();

        return Inertia::render('Admin/Dashboard', [
            'filters' => [
                'fiscal_year' => $year,
                'opd_id' => $opdId,
            ],
            'fiscalYears' => $years,
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'short_name']),
            'overview' => $this->analyticsService->getOverview($year, $allowed, $opdId),
            'monthlyTrend' => $this->analyticsService->getMonthlyTrend($year, $allowed, $opdId),
            'revenueBreakdown' => $this->analyticsService->getRevenueBreakdown($year, $allowed, $opdId),
            'expenditureBreakdown' => $this->analyticsService->getExpenditureBreakdown($year, $allowed, $opdId),
            'opdPerformance' => $this->analyticsService->getOpdPerformance($year, $allowed, $opdId),
        ]);
    }

    public function budgets(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $budgets = Budget::forUser($request->user())
            ->with(['opd:id,code,name,short_name', 'budgetVersion:id,fiscal_year_id,version_code,name,is_current', 'budgetVersion.fiscalYear:id,year'])
            ->whereHas('budgetVersion.fiscalYear', fn ($q) => $q->where('year', $year))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->whereHas('opd', fn ($o) => $o->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%")))
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Finance/Budgets', [
            'filters' => ['fiscal_year' => $year, 'search' => $search, 'status' => $status],
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'versions' => BudgetVersion::with('fiscalYear:id,year')->orderByDesc('effective_date')->get(),
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'accountCodes' => AccountCode::where('category', 'EXPENDITURE')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'budgets' => $budgets,
        ]);
    }

    public function revenues(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return Inertia::render('Admin/Finance/Revenues', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'selectedOpdId' => $opdId,
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'accountCodes' => AccountCode::where('category', 'REVENUE')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'breakdown' => $this->analyticsService->getRevenueBreakdown($year, $request->user()->allowedOpdIds(), $opdId),
        ]);
    }

    public function expenditures(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;
        $allowed = $request->user()->allowedOpdIds();

        return Inertia::render('Admin/Finance/Expenditures', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'selectedOpdId' => $opdId,
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'byAccount' => $this->analyticsService->getExpenditureBreakdown($year, $allowed, $opdId),
            'byOpd' => $this->analyticsService->getOpdPerformance($year, $allowed, $opdId),
        ]);
    }

    public function financing(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $fy = $years->firstWhere('year', $year);

        $items = $fy
            ? FinancingDetail::with('accountCode:id,code,name')
                ->where('fiscal_year_id', $fy->id)
                ->orderByDesc('direction') // RECEIPT before EXPENDITURE alphabetically: RECEIPT > EXPENDITURE
                ->get()
            : collect();

        return Inertia::render('Admin/Finance/Financing', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'accountCodes' => AccountCode::whereIn('category', ['FINANCING_RECEIPT', 'FINANCING_EXPENDITURE'])->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'category']),
            'items' => $items,
        ]);
    }

    public function realizations(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;
        $month = $request->filled('period_month') ? $request->integer('period_month') : null;
        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $realizations = Realization::forUser($request->user())
            ->with(['opd:id,code,name,short_name', 'fiscalYear:id,year', 'source:id,name'])
            ->whereHas('fiscalYear', fn ($q) => $q->where('year', $year))
            ->when($opdId !== null, fn ($q) => $q->where('opd_id', $opdId))
            ->when($month !== null, fn ($q) => $q->where('period_month', $month))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->whereHas('opd', fn ($o) => $o->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%")))
            ->orderByDesc('period_month')
            ->orderBy('opd_id')
            ->paginate(20)
            ->withQueryString();

        $pendingCorrections = RealizationCorrection::with(['realization.opd:id,code,name', 'realizationDetail.accountCode:id,code,name', 'requester:id,name'])
            ->whereHas('realization', fn ($q) => $q->forUser($request->user()))
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        return Inertia::render('Admin/Finance/Realizations', [
            'filters' => ['fiscal_year' => $year, 'opd_id' => $opdId, 'period_month' => $month, 'status' => $status, 'search' => $search],
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'accountCodes' => AccountCode::where('category', 'EXPENDITURE')->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'realizations' => $realizations,
            'corrections' => $pendingCorrections,
        ]);
    }

    public function opds(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        return Inertia::render('Admin/Organization/Opds', [
            'filters' => ['search' => $search, 'status' => $status],
            'opds' => Opd::forUser($request->user())
                ->with('parent:id,code,name')
                ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%")))
                ->when($status === 'ACTIVE', fn ($q) => $q->where('is_active', true))
                ->when($status === 'INACTIVE', fn ($q) => $q->where('is_active', false))
                ->orderBy('code')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    public function programs(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;
        $search = $request->string('search')->toString();
        $allowed = $request->user()->allowedOpdIds();

        $programs = Program::with(['opd:id,code,name', 'activities.subActivities'])
            ->whereHas('fiscalYear', fn ($q) => $q->where('year', $year))
            ->when($allowed !== null, fn ($q) => $q->whereIn('opd_id', $allowed))
            ->when($opdId !== null, fn ($q) => $q->where('opd_id', $opdId))
            ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%")))
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Organization/Programs', [
            'filters' => ['fiscal_year' => $year, 'opd_id' => $opdId, 'search' => $search],
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'programs' => $programs,
        ]);
    }

    public function accountCodes(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $category = $request->string('category')->toString();

        return Inertia::render('Admin/Master/AccountCodes', [
            'filters' => ['search' => $search, 'category' => $category],
            'accountCodes' => AccountCode::query()
                ->when($category !== '', fn ($q) => $q->where('category', $category))
                ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('code', 'ilike', "%{$search}%")->orWhere('name', 'ilike', "%{$search}%")))
                ->orderBy('code')
                ->paginate(40)
                ->withQueryString(),
        ]);
    }

    public function fiscalYears(): Response
    {
        return Inertia::render('Admin/Master/FiscalYears', [
            'fiscalYears' => FiscalYear::orderByDesc('year')->get(),
        ]);
    }

    public function imports(Request $request): Response
    {
        $batches = ImportBatch::forUser($request->user())
            ->with(['source:id,name', 'fiscalYear:id,year', 'opd:id,code,name', 'uploader:id,name'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return Inertia::render('Admin/Data/Imports', [
            'templates' => array_values($this->templateService->definitions()),
            'sources' => DataSource::where('is_active', true)->orderBy('name')->get(['id', 'name', 'source_type']),
            'fiscalYears' => FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']),
            'budgetVersions' => BudgetVersion::orderByDesc('effective_date')->get(['id', 'fiscal_year_id', 'version_code', 'name']),
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'batches' => $batches,
        ]);
    }

    public function analytics(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $allowed = $request->user()->allowedOpdIds();
        $fy = $years->firstWhere('year', $year);

        return Inertia::render('Admin/Analytics/Index', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'overview' => $this->analyticsService->getOverview($year, $allowed),
            'monthlyTrend' => $this->analyticsService->getMonthlyTrend($year, $allowed),
            'opdPerformance' => $this->analyticsService->getOpdPerformance($year, $allowed),
            'multiYearComparison' => $this->analyticsService->getMultiYearComparison($allowed),
            'versionComparison' => $fy ? $this->budgetService->compareVersions($fy->id, $allowed) : ['versions' => [], 'items' => []],
        ]);
    }

    public function reports(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $type = $request->string('type', 'opd')->toString();
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return Inertia::render('Admin/Reports/Index', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'selectedType' => $type,
            'selectedOpdId' => $opdId,
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'report' => $this->reportService->buildReportData($type, $year, $request->user(), $opdId),
        ]);
    }

    public function publications(): Response
    {
        return Inertia::render('Admin/Publications/Index', [
            'fiscalYears' => FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']),
            'publications' => Publication::with(['fiscalYear:id,year,name', 'documents', 'items:id,publication_id,item_type,source_reference,created_at'])
                ->orderByDesc('updated_at')
                ->paginate(15),
        ]);
    }

    public function users(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $role = $request->string('role')->toString();

        return Inertia::render('Admin/System/Users', [
            'filters' => ['search' => $search, 'role' => $role],
            'users' => User::with(['roles:id,name,display_name', 'opds:id,code,name'])
                ->when($role !== '', fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $role)))
                ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'ilike', "%{$search}%")->orWhere('email', 'ilike', "%{$search}%")))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'roles' => Role::orderBy('name')->get(['id', 'name', 'display_name', 'description']),
            'opds' => Opd::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function roles(): Response
    {
        return Inertia::render('Admin/System/Roles', [
            'roles' => Role::with('permissions:id,name,group_name,description')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('group_name')->orderBy('name')->get(),
        ]);
    }

    public function auditLogs(Request $request): Response
    {
        $action = $request->string('action')->toString();
        $userId = $request->string('user_id')->toString();
        $startDate = $request->string('start_date')->toString();
        $endDate = $request->string('end_date')->toString();

        $logs = AuditLog::with('user:id,name,email')
            ->when($action !== '', fn ($q) => $q->where('action', 'ilike', "%{$action}%"))
            ->when($userId !== '', fn ($q) => $q->where('user_id', $userId))
            ->when($startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Admin/System/AuditLogs', [
            'filters' => ['action' => $action, 'user_id' => $userId, 'start_date' => $startDate, 'end_date' => $endDate],
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'logs' => $logs,
        ]);
    }

    public function settings(): Response
    {
        return Inertia::render('Admin/System/Settings', [
            'settings' => SystemSetting::orderBy('key')->get(),
        ]);
    }
}
