<?php

namespace App\Domain\Realization\Models;

use App\Domain\Budget\Models\BudgetDetail;
use App\Domain\Master\Models\AccountCode;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RealizationDetail extends Model
{
    use HasUuids;

    protected $fillable = [
        'realization_id',
        'account_code_id',
        'budget_detail_id',
        'amount',
        'transaction_ref',
        'transaction_date',
        'description',
        'is_reversal',
        'reversed_detail_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
            'is_reversal' => 'boolean',
        ];
    }

    public function realization(): BelongsTo
    {
        return $this->belongsTo(Realization::class, 'realization_id');
    }

    public function accountCode(): BelongsTo
    {
        return $this->belongsTo(AccountCode::class, 'account_code_id');
    }

    public function budgetDetail(): BelongsTo
    {
        return $this->belongsTo(BudgetDetail::class, 'budget_detail_id');
    }

    public function reversedDetail(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_detail_id');
    }
}
