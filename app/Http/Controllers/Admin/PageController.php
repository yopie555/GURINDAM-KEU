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

        $budgets = Budget::forUser($request->user())
            ->with(['opd:id,code,name', 'budgetVersion:id,fiscal_year_id,version_code,name,is_current', 'budgetVersion.fiscalYear:id,year'])
            ->whereHas('budgetVersion.fiscalYear', fn ($q) => $q->where('year', $year))
            ->orderByDesc('updated_at')
            ->paginate(20);

        return Inertia::render('Admin/Finance/Budgets', [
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

        return Inertia::render('Admin/Finance/Revenues', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'breakdown' => $this->analyticsService->getRevenueBreakdown($year, $request->user()->allowedOpdIds()),
        ]);
    }

    public function expenditures(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $allowed = $request->user()->allowedOpdIds();

        return Inertia::render('Admin/Finance/Expenditures', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'byAccount' => $this->analyticsService->getExpenditureBreakdown($year, $allowed),
            'byOpd' => $this->analyticsService->getOpdPerformance($year, $allowed),
        ]);
    }

    public function financing(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $fy = $years->firstWhere('year', $year);

        $items = $fy
            ? FinancingDetail::with('accountCode:id,code,name')->where('fiscal_year_id', $fy->id)->orderBy('direction')->get()
            : collect();

        return Inertia::render('Admin/Finance/Financing', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'items' => $items,
        ]);
    }

    public function realizations(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);

        $realizations = Realization::forUser($request->user())
            ->with(['opd:id,code,name', 'fiscalYear:id,year', 'source:id,name', 'details.accountCode:id,code,name'])
            ->whereHas('fiscalYear', fn ($q) => $q->where('year', $year))
            ->orderByDesc('period_month')
            ->paginate(20);

        $pendingCorrections = RealizationCorrection::with(['realization.opd:id,code,name', 'realizationDetail.accountCode:id,code,name', 'requester:id,name'])
            ->whereHas('realization', fn ($q) => $q->forUser($request->user()))
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        return Inertia::render('Admin/Finance/Realizations', [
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
        return Inertia::render('Admin/Organization/Opds', [
            'opds' => Opd::forUser($request->user())->with('parent:id,code,name')->orderBy('code')->paginate(30),
        ]);
    }

    public function programs(Request $request): Response
    {
        $years = FiscalYear::orderByDesc('year')->get(['id', 'year', 'name']);
        $year = $request->integer('fiscal_year', $years->first()?->year ?? 2026);
        $allowed = $request->user()->allowedOpdIds();

        $programs = Program::with(['opd:id,code,name', 'activities.subActivities'])
            ->whereHas('fiscalYear', fn ($q) => $q->where('year', $year))
            ->when($allowed !== null, fn ($q) => $q->whereIn('opd_id', $allowed))
            ->orderBy('code')
            ->paginate(20);

        return Inertia::render('Admin/Organization/Programs', [
            'fiscalYears' => $years,
            'selectedYear' => $year,
            'opds' => Opd::forUser($request->user())->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'programs' => $programs,
        ]);
    }

    public function accountCodes(Request $request): Response
    {
        return Inertia::render('Admin/Master/AccountCodes', [
            'accountCodes' => AccountCode::orderBy('code')->paginate(40),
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
            'publications' => Publication::with(['fiscalYear:id,year,name', 'documents'])
                ->orderByDesc('updated_at')
                ->paginate(15),
        ]);
    }

    public function users(): Response
    {
        return Inertia::render('Admin/System/Users', [
            'users' => User::with(['roles:id,name,display_name', 'opds:id,code,name'])->orderBy('name')->paginate(25),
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
        $logs = AuditLog::with('user:id,name,email')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->orderByDesc('created_at')
            ->paginate(30);

        return Inertia::render('Admin/System/AuditLogs', [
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
