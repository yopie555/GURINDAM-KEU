<?php

namespace App\Domain\Budget\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetRevision extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'budget_detail_id',
        'old_amount',
        'new_amount',
        'reason',
        'revision_date',
        'revised_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_amount' => 'decimal:2',
            'new_amount' => 'decimal:2',
            'revision_date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function budgetDetail(): BelongsTo
    {
        return $this->belongsTo(BudgetDetail::class, 'budget_detail_id');
    }

    public function revisedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revised_by');
    }
}
