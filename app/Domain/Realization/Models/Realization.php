<?php

namespace App\Domain\Realization\Models;

use App\Domain\Import\Models\DataSource;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Organization\Models\Opd;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Realization extends Model
{
    use HasUuids;

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_VERIFIED = 'VERIFIED';

    public const STATUS_CORRECTED = 'CORRECTED';

    protected $fillable = [
        'fiscal_year_id',
        'opd_id',
        'period_year',
        'period_month',
        'source_id',
        'source_batch_id',
        'status',
        'total_amount',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'total_amount' => 'decimal:2',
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

    public function source(): BelongsTo
    {
        return $this->belongsTo(DataSource::class, 'source_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(RealizationDetail::class, 'realization_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(RealizationCorrection::class, 'realization_id');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        $allowed = $user->allowedOpdIds();
        if ($allowed === null) {
            return $query;
        }

        return $query->whereIn('opd_id', $allowed);
    }
}
