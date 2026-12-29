<?php

namespace App\Domain\Master\Models;

use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Organization\Models\Program;
use App\Domain\Realization\Models\Realization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FiscalYear extends Model
{
    use HasUuids;

    public const STATUS_PLANNING = 'PLANNING';

    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_CLOSED = 'CLOSED';

    protected $fillable = [
        'year',
        'name',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
        ];
    }

    public function budgetVersions(): HasMany
    {
        return $this->hasMany(BudgetVersion::class, 'fiscal_year_id');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class, 'fiscal_year_id');
    }

    public function realizations(): HasMany
    {
        return $this->hasMany(Realization::class, 'fiscal_year_id');
    }
}
