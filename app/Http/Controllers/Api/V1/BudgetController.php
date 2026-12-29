<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Budget\Services\BudgetService;
use App\Domain\Master\Models\FiscalYear;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgetService,
        private readonly AnalyticsService $analyticsService,
    ) {}

    public function versions(Request $request): JsonResponse
    {
        $versions = BudgetVersion::with('fiscalYear:id,year,name')
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->orderByDesc('effective_date')
            ->get();

        return ApiResponse::success($versions, 'Daftar versi anggaran berhasil diambil');
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Budget::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $items = Budget::query()
            ->forUser($request->user())
            ->with(['opd:id,code,name', 'budgetVersion:id,fiscal_year_id,version_code,name,is_current', 'budgetVersion.fiscalYear:id,year,name'])
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('budgetVersion.fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->when($request->filled('opd_id'), fn ($q) => $q->where('opd_id', $request->string('opd_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('updated_at')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar anggaran berhasil diambil');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'budget_version_id' => ['required', 'uuid', 'exists:budget_versions,id'],
            'opd_id' => ['required', 'uuid', 'exists:opd,id'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.account_code_id' => ['required', 'uuid', 'exists:account_codes,id'],
            'details.*.program_id' => ['nullable', 'uuid', 'exists:programs,id'],
            'details.*.activity_id' => ['nullable', 'uuid', 'exists:activities,id'],
            'details.*.sub_activity_id' => ['nullable', 'uuid', 'exists:sub_activities,id'],
            'details.*.description' => ['nullable', 'string', 'max:255'],
            'details.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        Gate::authorize('create', [Budget::class, $data['opd_id']]);

        $budget = $this->budgetService->createOrGetDraft(
            $data['budget_version_id'],
            $data['opd_id'],
            $data['details'],
            $request->user()
        );

        return ApiResponse::success($budget, 'Draft anggaran berhasil disimpan', 201);
    }

    public function show(Budget $budget): JsonResponse
    {
        Gate::authorize('view', $budget);

        return ApiResponse::success(
            $budget->load([
                'opd:id,code,name',
                'budgetVersion.fiscalYear:id,year,name',
                'details.accountCode:id,code,name,category',
                'details.program:id,code,name',
                'details.activity:id,code,name',
                'details.subActivity:id,code,name',
                'details.revisions',
            ]),
            'Detail anggaran berhasil diambil'
        );
    }

    public function update(Request $request, Budget $budget): JsonResponse
    {
        Gate::authorize('update', $budget);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.id' => ['nullable', 'uuid'],
            'details.*.account_code_id' => ['required', 'uuid', 'exists:account_codes,id'],
            'details.*.program_id' => ['nullable', 'uuid', 'exists:programs,id'],
            'details.*.activity_id' => ['nullable', 'uuid', 'exists:activities,id'],
            'details.*.sub_activity_id' => ['nullable', 'uuid', 'exists:sub_activities,id'],
            'details.*.description' => ['nullable', 'string', 'max:255'],
            'details.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        $updated = $this->budgetService->updateDraft($budget, $data['details'], $request->user(), $data['reason'] ?? null);

        return ApiResponse::success($updated, 'Draft anggaran berhasil diperbarui');
    }

    public function submit(Request $request, Budget $budget): JsonResponse
    {
        Gate::authorize('submit', $budget);

        $submitted = $this->budgetService->submit($budget, $request->user());

        return ApiResponse::success($submitted, 'Anggaran berhasil diajukan untuk persetujuan');
    }

    public function approve(Request $request, Budget $budget): JsonResponse
    {
        Gate::authorize('approve', $budget);

        $data = $request->validate([
            'approved' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->budgetService->approve(
            $budget,
            $request->user(),
            $data['approved'] ?? true,
            $data['notes'] ?? null
        );

        return ApiResponse::success($result, ($data['approved'] ?? true) ? 'Anggaran berhasil disetujui' : 'Anggaran ditolak');
    }

    public function summary(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Budget::class);

        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;
        $allowed = $request->user()->allowedOpdIds();

        return ApiResponse::success([
            'overview' => $this->analyticsService->getOverview($year, $allowed, $opdId),
            'by_opd' => $this->analyticsService->getOpdPerformance($year, $allowed, $opdId),
            'by_account' => $this->analyticsService->getExpenditureBreakdown($year, $allowed, $opdId),
        ], 'Ringkasan anggaran berhasil diambil');
    }

    public function comparison(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Budget::class);

        $year = $request->integer('fiscal_year', 2026);
        $fiscalYear = FiscalYear::where('year', $year)->first();
        if (! $fiscalYear) {
            return ApiResponse::error('Tahun anggaran tidak ditemukan.', 404);
        }

        $comparison = $this->budgetService->compareVersions($fiscalYear->id, $request->user()->allowedOpdIds());

        return ApiResponse::success($comparison, 'Perbandingan versi anggaran berhasil diambil');
    }
}
