<?php

namespace App\Domain\Organization\Models;

use App\Domain\Budget\Models\Budget;
use App\Domain\Master\Models\Region;
use App\Domain\Realization\Models\Realization;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opd extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'opd';

    protected $fillable = [
        'region_id',
        'code',
        'name',
        'short_name',
        'parent_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_opd_access', 'opd_id', 'user_id');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class, 'opd_id');
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class, 'opd_id');
    }

    public function realizations(): HasMany
    {
        return $this->hasMany(Realization::class, 'opd_id');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        $allowed = $user->allowedOpdIds();
        if ($allowed === null) {
            return $query;
        }

        return $query->whereIn('id', $allowed);
    }

    public function isUsedInTransactions(): bool
    {
        return $this->budgets()->exists() || $this->realizations()->exists();
    }
}
