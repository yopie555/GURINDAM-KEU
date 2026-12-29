<?php

namespace App\Domain\Budget\Models;

use App\Domain\Master\Models\AccountCode;
use App\Domain\Organization\Models\Activity;
use App\Domain\Organization\Models\Program;
use App\Domain\Organization\Models\SubActivity;
use App\Domain\Realization\Models\RealizationDetail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetDetail extends Model
{
    use HasUuids;

    protected $fillable = [
        'budget_id',
        'account_code_id',
        'program_id',
        'activity_id',
        'sub_activity_id',
        'description',
        'amount',
        'source_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class, 'budget_id');
    }

    public function accountCode(): BelongsTo
    {
        return $this->belongsTo(AccountCode::class, 'account_code_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    public function subActivity(): BelongsTo
    {
        return $this->belongsTo(SubActivity::class, 'sub_activity_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(BudgetRevision::class, 'budget_detail_id');
    }

    public function realizationDetails(): HasMany
    {
        return $this->hasMany(RealizationDetail::class, 'budget_detail_id');
    }
}
