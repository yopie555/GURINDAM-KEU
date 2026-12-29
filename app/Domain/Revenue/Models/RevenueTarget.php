<?php

namespace App\Domain\Revenue\Models;

use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Organization\Models\Opd;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueTarget extends Model
{
    use HasUuids;

    protected $fillable = [
        'fiscal_year_id',
        'budget_version_id',
        'account_code_id',
        'opd_id',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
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

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }
}
