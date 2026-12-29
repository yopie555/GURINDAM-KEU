<?php

namespace App\Domain\Import\Models;

use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Organization\Models\Opd;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    use HasUuids;

    public const TYPE_BUDGET = 'BUDGET';

    public const TYPE_REALIZATION = 'REALIZATION';

    public const TYPE_REVENUE = 'REVENUE';

    public const TYPE_FINANCING = 'FINANCING';

    public const STATUS_UPLOADED = 'UPLOADED';

    public const STATUS_PARSED = 'PARSED';

    public const STATUS_VALIDATING = 'VALIDATING';

    public const STATUS_VALIDATED = 'VALIDATED';

    public const STATUS_VALIDATION_FAILED = 'VALIDATION_FAILED';

    public const STATUS_SUBMITTED = 'SUBMITTED';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_POSTED = 'POSTED';

    public const STATUS_POST_FAILED = 'POST_FAILED';

    protected $fillable = [
        'source_id',
        'fiscal_year_id',
        'opd_id',
        'budget_version_id',
        'data_type',
        'original_filename',
        'file_path',
        'file_hash',
        'file_size',
        'column_mapping',
        'status',
        'total_rows',
        'valid_rows',
        'warning_rows',
        'error_rows',
        'uploaded_by',
        'validated_at',
        'posted_at',
        'error_summary',
    ];

    protected function casts(): array
    {
        return [
            'column_mapping' => 'array',
            'file_size' => 'integer',
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'warning_rows' => 'integer',
            'error_rows' => 'integer',
            'validated_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(DataSource::class, 'source_id');
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class, 'fiscal_year_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function budgetVersion(): BelongsTo
    {
        return $this->belongsTo(BudgetVersion::class, 'budget_version_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class, 'import_batch_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ImportApproval::class, 'import_batch_id');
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
