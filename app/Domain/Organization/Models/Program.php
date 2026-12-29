<?php

namespace App\Domain\Organization\Models;

use App\Domain\Budget\Models\BudgetDetail;
use App\Domain\Master\Models\FiscalYear;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'fiscal_year_id',
        'opd_id',
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class, 'fiscal_year_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'program_id');
    }

    public function budgetDetails(): HasMany
    {
        return $this->hasMany(BudgetDetail::class, 'program_id');
    }
}
