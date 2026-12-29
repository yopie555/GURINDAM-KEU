<?php

namespace App\Domain\Budget\Services;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetDetail;
use App\Domain\Budget\Models\BudgetRevision;
use App\Domain\Budget\Models\BudgetVersion;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetService
{
    public function __construct(private readonly AnalyticsService $analyticsService) {}

    public function createOrGetDraft(string $budgetVersionId, string $opdId, array $details, User $actor): Budget
    {
        return DB::transaction(function () use ($budgetVersionId, $opdId, $details, $actor) {
            $budget = Budget::firstOrCreate(
                [
                    'budget_version_id' => $budgetVersionId,
                    'opd_id' => $opdId,
                ],
                [
                    'status' => Budget::STATUS_DRAFT,
                    'total_amount' => '0.00',
                ]
            );

            if (! in_array($budget->status, [Budget::STATUS_DRAFT, Budget::STATUS_REJECTED], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Anggaran yang sudah diajukan atau disetujui tidak dapat diubah langsung.'],
                ]);
            }

            foreach ($details as $item) {
                $detail = BudgetDetail::create([
                    'budget_id' => $budget->id,
                    'account_code_id' => $item['account_code_id'],
                    'program_id' => $item['program_id'] ?? null,
                    'activity_id' => $item['activity_id'] ?? null,
                    'sub_activity_id' => $item['sub_activity_id'] ?? null,
                    'description' => $item['description'] ?? null,
                    'amount' => Money::normalize($item['amount']),
                ]);

                AuditLogger::log('BUDGET_DETAIL_CREATED', 'BudgetDetail', $detail->id, null, $detail->toArray(), null, $actor);
            }

            $this->recalculateTotal($budget);

            return $budget->fresh(['details.accountCode', 'opd', 'budgetVersion.fiscalYear']);
        });
    }

    public function updateDraft(Budget $budget, array $details, User $actor, ?string $revisionReason = null): Budget
    {
        return DB::transaction(function () use ($budget, $details, $actor, $revisionReason) {
            if (! in_array($budget->status, [Budget::STATUS_DRAFT, Budget::STATUS_REJECTED], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya anggaran berstatus DRAFT atau REJECTED yang dapat diubah.'],
                ]);
            }

            $before = ['total_amount' => $budget->total_amount, 'status' => $budget->status];

            foreach ($details as $item) {
                if (! empty($item['id'])) {
                    $detail = BudgetDetail::where('budget_id', $budget->id)->findOrFail($item['id']);
                    $oldAmount = $detail->amount;
                    $newAmount = Money::normalize($item['amount']);

                    if (Money::compare($oldAmount, $newAmount) !== 0) {
                        BudgetRevision::create([
                            'budget_detail_id' => $detail->id,
                            'old_amount' => $oldAmount,
                            'new_amount' => $newAmount,
                            'reason' => $revisionReason ?? ($item['reason'] ?? 'Pembaruan draft anggaran'),
                            'revision_date' => now('Asia/Jakarta')->toDateString(),
                            'revised_by' => $actor->id,
                            'created_at' => now('Asia/Jakarta'),
                        ]);
                    }

                    $detail->update([
                        'account_code_id' => $item['account_code_id'],
                        'program_id' => $item['program_id'] ?? null,
                        'activity_id' => $item['activity_id'] ?? null,
                        'sub_activity_id' => $item['sub_activity_id'] ?? null,
                        'description' => $item['description'] ?? null,
                        'amount' => $newAmount,
                    ]);
                } else {
                    BudgetDetail::create([
                        'budget_id' => $budget->id,
                        'account_code_id' => $item['account_code_id'],
                        'program_id' => $item['program_id'] ?? null,
                        'activity_id' => $item['activity_id'] ?? null,
                        'sub_activity_id' => $item['sub_activity_id'] ?? null,
                        'description' => $item['description'] ?? null,
                        'amount' => Money::normalize($item['amount']),
                    ]);
                }
            }

            if ($budget->status === Budget::STATUS_REJECTED) {
                $budget->status = Budget::STATUS_DRAFT;
                $budget->rejection_notes = null;
                $budget->save();
            }

            $this->recalculateTotal($budget);

            AuditLogger::log('BUDGET_UPDATED', 'Budget', $budget->id, $before, [
                'total_amount' => $budget->total_amount,
                'status' => $budget->status,
            ], $revisionReason, $actor);

            return $budget->fresh(['details.accountCode', 'opd', 'budgetVersion.fiscalYear']);
        });
    }

    public function submit(Budget $budget, User $actor): Budget
    {
        if (! in_array($budget->status, [Budget::STATUS_DRAFT, Budget::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => ['Anggaran tidak berada pada status yang dapat diajukan.'],
            ]);
        }

        if ($budget->details()->count() === 0) {
            throw ValidationException::withMessages([
                'details' => ['Anggaran harus memiliki minimal 1 rincian sebelum diajukan.'],
            ]);
        }

        $before = ['status' => $budget->status];
        $budget->update([
            'status' => Budget::STATUS_SUBMITTED,
            'submitted_by' => $actor->id,
            'submitted_at' => now('Asia/Jakarta'),
        ]);

        AuditLogger::log('BUDGET_SUBMITTED', 'Budget', $budget->id, $before, ['status' => $budget->status], null, $actor);

        return $budget->fresh();
    }

    public function approve(Budget $budget, User $actor, bool $approved = true, ?string $notes = null): Budget
    {
        return DB::transaction(function () use ($budget, $actor, $approved, $notes) {
            $locked = Budget::lockForUpdate()->findOrFail($budget->id);
            if ($locked->status !== Budget::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya anggaran berstatus SUBMITTED yang dapat diverifikasi.'],
                ]);
            }

            $before = ['status' => $locked->status];
            if ($approved) {
                $locked->update([
                    'status' => Budget::STATUS_APPROVED,
                    'approved_by' => $actor->id,
                    'approved_at' => now('Asia/Jakarta'),
                    'rejection_notes' => null,
                ]);
                AuditLogger::log('BUDGET_APPROVED', 'Budget', $locked->id, $before, ['status' => Budget::STATUS_APPROVED], $notes, $actor);
                $this->analyticsService->invalidateCaches($locked->budgetVersion->fiscalYear->year ?? null);
            } else {
                $locked->update([
                    'status' => Budget::STATUS_REJECTED,
                    'approved_by' => $actor->id,
                    'approved_at' => now('Asia/Jakarta'),
                    'rejection_notes' => $notes ?? 'Ditolak verifikator',
                ]);
                AuditLogger::log('BUDGET_REJECTED', 'Budget', $locked->id, $before, ['status' => Budget::STATUS_REJECTED], $notes, $actor);
            }

            return $locked->fresh();
        });
    }

    public function recalculateTotal(Budget $budget): string
    {
        $total = '0.00';
        foreach ($budget->details()->pluck('amount') as $amount) {
            $total = Money::add($total, (string) $amount);
        }

        $budget->update(['total_amount' => $total]);

        return $total;
    }

    public function compareVersions(string $fiscalYearId, ?array $allowedOpdIds = null): array
    {
        $versions = BudgetVersion::where('fiscal_year_id', $fiscalYearId)
            ->orderBy('effective_date')
            ->get();

        $query = DB::table('budgets as b')
            ->join('opd as o', 'o.id', '=', 'b.opd_id')
            ->join('budget_versions as bv', 'bv.id', '=', 'b.budget_version_id')
            ->where('bv.fiscal_year_id', $fiscalYearId)
            ->where('b.status', Budget::STATUS_APPROVED)
            ->select('o.id as opd_id', 'o.code as opd_code', 'o.name as opd_name', 'bv.id as version_id', 'bv.version_code', 'b.total_amount');

        if ($allowedOpdIds !== null) {
            $query->whereIn('o.id', $allowedOpdIds);
        }

        $rows = $query->get();
        $byOpd = [];
        foreach ($rows as $row) {
            if (! isset($byOpd[$row->opd_id])) {
                $byOpd[$row->opd_id] = [
                    'opd_id' => $row->opd_id,
                    'opd_code' => $row->opd_code,
                    'opd_name' => $row->opd_name,
                    'versions' => [],
                ];
            }
            $byOpd[$row->opd_id]['versions'][$row->version_code] = Money::normalize($row->total_amount);
        }

        return [
            'versions' => $versions->map(fn ($v) => [
                'id' => $v->id,
                'version_code' => $v->version_code,
                'name' => $v->name,
                'effective_date' => $v->effective_date?->toDateString(),
                'is_current' => $v->is_current,
            ])->values()->all(),
            'items' => array_values($byOpd),
        ];
    }
}
