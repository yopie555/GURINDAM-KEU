<?php

namespace App\Domain\Financing\Models;

use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Import\Models\DataSource;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancingDetail extends Model
{
    use HasUuids;

    public const DIRECTION_RECEIPT = 'RECEIPT';

    public const DIRECTION_EXPENDITURE = 'EXPENDITURE';

    protected $fillable = [
        'fiscal_year_id',
        'budget_version_id',
        'account_code_id',
        'direction',
        'budget_amount',
        'realization_amount',
        'period_month',
        'source_id',
        'source_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'budget_amount' => 'decimal:2',
            'realization_amount' => 'decimal:2',
            'period_month' => 'integer',
        ];
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class, 'fiscal_year_id');
    }

    public function budgetVersion(): BelongsTo
    {
        return $this->belongsTo(BudgetVersion::class, 'budget_version_id');
    }

    public function accountCode(): BelongsTo
    {
        return $this->belongsTo(AccountCode::class, 'account_code_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(DataSource::class, 'source_id');
    }
}
