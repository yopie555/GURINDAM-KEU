<?php

namespace App\Domain\Realization\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RealizationCorrection extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    protected $fillable = [
        'realization_id',
        'realization_detail_id',
        'original_amount',
        'corrected_amount',
        'reason',
        'status',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2',
            'corrected_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function realization(): BelongsTo
    {
        return $this->belongsTo(Realization::class, 'realization_id');
    }

    public function realizationDetail(): BelongsTo
    {
        return $this->belongsTo(RealizationDetail::class, 'realization_detail_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
