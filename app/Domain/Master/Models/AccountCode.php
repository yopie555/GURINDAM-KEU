<?php

namespace App\Domain\Master\Models;

use App\Domain\Budget\Models\BudgetDetail;
use App\Domain\Realization\Models\RealizationDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccountCode extends Model
{
    use HasUuids, SoftDeletes;

    public const CATEGORY_REVENUE = 'REVENUE';

    public const CATEGORY_EXPENDITURE = 'EXPENDITURE';

    public const CATEGORY_FINANCING_RECEIPT = 'FINANCING_RECEIPT';

    public const CATEGORY_FINANCING_EXPENDITURE = 'FINANCING_EXPENDITURE';

    protected $fillable = [
        'code',
        'name',
        'level',
        'parent_id',
        'category',
        'valid_from',
        'valid_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'valid_from' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function budgetDetails(): HasMany
    {
        return $this->hasMany(BudgetDetail::class, 'account_code_id');
    }

    public function realizationDetails(): HasMany
    {
        return $this->hasMany(RealizationDetail::class, 'account_code_id');
    }

    public function scopeValidOn(Builder $query, string $date): Builder
    {
        return $query->where('valid_from', '<=', $date)
            ->where(function (Builder $q) use ($date) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', $date);
            });
    }

    public function isValidForYear(int $year): bool
    {
        $startOfYear = "{$year}-01-01";
        $endOfYear = "{$year}-12-31";

        if ($this->valid_from->toDateString() > $endOfYear) {
            return false;
        }

        if ($this->valid_until !== null && $this->valid_until->toDateString() < $startOfYear) {
            return false;
        }

        return true;
    }

    public function isUsedInTransactions(): bool
    {
        return $this->budgetDetails()->exists() || $this->realizationDetails()->exists();
    }
}
