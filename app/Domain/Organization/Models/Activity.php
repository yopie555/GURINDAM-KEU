<?php

namespace App\Domain\Organization\Models;

use App\Domain\Budget\Models\BudgetDetail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'program_id',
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

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function subActivities(): HasMany
    {
        return $this->hasMany(SubActivity::class, 'activity_id');
    }

    public function budgetDetails(): HasMany
    {
        return $this->hasMany(BudgetDetail::class, 'activity_id');
    }
}
