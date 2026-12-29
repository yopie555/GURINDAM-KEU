<?php

namespace App\Domain\Realization\Services;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Budget\Models\BudgetDetail;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Realization\Models\Realization;
use App\Domain\Realization\Models\RealizationCorrection;
use App\Domain\Realization\Models\RealizationDetail;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RealizationService
{
    public function __construct(private readonly AnalyticsService $analyticsService) {}

    public function recordRealization(array $payload, User $actor): Realization
    {
        return DB::transaction(function () use ($payload, $actor) {
            $fiscalYear = FiscalYear::findOrFail($payload['fiscal_year_id']);

            $realization = Realization::firstOrCreate(
                [
                    'fiscal_year_id' => $fiscalYear->id,
                    'opd_id' => $payload['opd_id'],
                    'period_year' => $payload['period_year'] ?? $fiscalYear->year,
                    'period_month' => $payload['period_month'],
                    'source_id' => $payload['source_id'] ?? null,
                ],
                [
                    'status' => Realization::STATUS_VERIFIED,
                    'total_amount' => '0.00',
                    'created_by' => $actor->id,
                ]
            );

            foreach ($payload['details'] as $item) {
                $account = AccountCode::findOrFail($item['account_code_id']);
                if (! $account->isValidForYear($fiscalYear->year)) {
                    throw ValidationException::withMessages([
                        'account_code_id' => ["Kode rekening {$account->code} tidak berlaku pada tahun anggaran {$fiscalYear->year}."],
                    ]);
                }

                if (! empty($item['budget_detail_id'])) {
                    $bd = BudgetDetail::with('budget.budgetVersion')->findOrFail($item['budget_detail_id']);
                    if ($bd->budget->opd_id !== $payload['opd_id']) {
                        throw ValidationException::withMessages([
                            'budget_detail_id' => ['OPD realisasi tidak sesuai dengan OPD rincian anggaran yang dirujuk.'],
                        ]);
                    }
                    if ($bd->budget->budgetVersion->fiscal_year_id !== $fiscalYear->id) {
                        throw ValidationException::withMessages([
                            'budget_detail_id' => ['Tahun anggaran realisasi tidak sesuai dengan anggaran yang dirujuk.'],
                        ]);
                    }
                }

                $duplicate = RealizationDetail::where('realization_id', $realization->id)
                    ->where('transaction_ref', $item['transaction_ref'])
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'transaction_ref' => ["Duplikasi nomor referensi transaksi: {$item['transaction_ref']}."],
                    ]);
                }

                RealizationDetail::create([
                    'realization_id' => $realization->id,
                    'account_code_id' => $account->id,
                    'budget_detail_id' => $item['budget_detail_id'] ?? null,
                    'amount' => Money::normalize($item['amount']),
                    'transaction_ref' => $item['transaction_ref'],
                    'transaction_date' => $item['transaction_date'] ?? null,
                    'description' => $item['description'] ?? null,
                ]);
            }

            $this->recalculateTotal($realization);

            AuditLogger::log('REALIZATION_RECORDED', 'Realization', $realization->id, null, [
                'opd_id' => $realization->opd_id,
                'period_month' => $realization->period_month,
                'total_amount' => $realization->total_amount,
            ], null, $actor);

            $this->analyticsService->invalidateCaches($fiscalYear->year);

            return $realization->fresh(['details.accountCode', 'opd', 'fiscalYear']);
        });
    }

    public function requestCorrection(Realization $realization, array $data, User $actor): RealizationCorrection
    {
        $detail = RealizationDetail::where('realization_id', $realization->id)
            ->findOrFail($data['realization_detail_id']);

        if ($detail->is_reversal) {
            throw ValidationException::withMessages([
                'realization_detail_id' => ['Transaksi pembalik tidak dapat dikoreksi lagi.'],
            ]);
        }

        $correction = RealizationCorrection::create([
            'realization_id' => $realization->id,
            'realization_detail_id' => $detail->id,
            'original_amount' => $detail->amount,
            'corrected_amount' => Money::normalize($data['corrected_amount']),
            'reason' => $data['reason'],
            'status' => RealizationCorrection::STATUS_PENDING,
            'requested_by' => $actor->id,
        ]);

        AuditLogger::log('REALIZATION_CORRECTION_REQUESTED', 'RealizationCorrection', $correction->id, [
            'original_amount' => $detail->amount,
        ], [
            'corrected_amount' => $correction->corrected_amount,
        ], $data['reason'], $actor);

        return $correction;
    }

    public function reviewCorrection(RealizationCorrection $correction, bool $approved, User $actor, ?string $notes = null): RealizationCorrection
    {
        return DB::transaction(function () use ($correction, $approved, $actor, $notes) {
            $locked = RealizationCorrection::lockForUpdate()->findOrFail($correction->id);
            if ($locked->status !== RealizationCorrection::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => ['Permintaan koreksi sudah diproses sebelumnya.'],
                ]);
            }

            $detail = RealizationDetail::findOrFail($locked->realization_detail_id);
            $realization = Realization::with('fiscalYear')->findOrFail($locked->realization_id);
            $beforeTotal = $realization->total_amount;

            if (! $approved) {
                $locked->update([
                    'status' => RealizationCorrection::STATUS_REJECTED,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now('Asia/Jakarta'),
                ]);

                AuditLogger::log('REALIZATION_CORRECTION_REJECTED', 'RealizationCorrection', $locked->id, null, [
                    'status' => RealizationCorrection::STATUS_REJECTED,
                ], $notes ?? $locked->reason, $actor);

                return $locked->fresh();
            }

            // Create traceable reversal entry + new adjusted entry (FR-029)
            $reversalRef = $detail->transaction_ref.'-REV-'.substr($locked->id, 0, 8);
            $correctedRef = $detail->transaction_ref.'-COR-'.substr($locked->id, 0, 8);

            RealizationDetail::create([
                'realization_id' => $realization->id,
                'account_code_id' => $detail->account_code_id,
                'budget_detail_id' => $detail->budget_detail_id,
                'amount' => Money::mul($detail->amount, '-1'),
                'transaction_ref' => $reversalRef,
                'transaction_date' => now('Asia/Jakarta')->toDateString(),
                'description' => 'Pembalikan koreksi: '.$locked->reason,
                'is_reversal' => true,
                'reversed_detail_id' => $detail->id,
            ]);

            RealizationDetail::create([
                'realization_id' => $realization->id,
                'account_code_id' => $detail->account_code_id,
                'budget_detail_id' => $detail->budget_detail_id,
                'amount' => $locked->corrected_amount,
                'transaction_ref' => $correctedRef,
                'transaction_date' => now('Asia/Jakarta')->toDateString(),
                'description' => 'Nilai koreksi: '.$locked->reason,
                'is_reversal' => false,
                'reversed_detail_id' => $detail->id,
            ]);

            $realization->status = Realization::STATUS_CORRECTED;
            $realization->save();
            $newTotal = $this->recalculateTotal($realization);

            $locked->update([
                'status' => RealizationCorrection::STATUS_APPROVED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now('Asia/Jakarta'),
            ]);

            AuditLogger::log('REALIZATION_CORRECTION_APPROVED', 'Realization', $realization->id, [
                'total_amount' => $beforeTotal,
                'detail_amount' => $locked->original_amount,
            ], [
                'total_amount' => $newTotal,
                'detail_amount' => $locked->corrected_amount,
            ], $locked->reason, $actor);

            $this->analyticsService->invalidateCaches($realization->fiscalYear?->year);

            return $locked->fresh();
        });
    }

    public function recalculateTotal(Realization $realization): string
    {
        $total = '0.00';
        foreach ($realization->details()->pluck('amount') as $amount) {
            $total = Money::add($total, (string) $amount);
        }

        $realization->update(['total_amount' => $total]);

        return $total;
    }
}
