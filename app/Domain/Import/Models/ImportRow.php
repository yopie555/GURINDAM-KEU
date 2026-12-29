<?php

namespace App\Domain\Import\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportRow extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_VALID = 'VALID';

    public const STATUS_WARNING = 'WARNING';

    public const STATUS_ERROR = 'ERROR';

    public $timestamps = false;

    protected $table = 'staging.import_rows';

    protected $fillable = [
        'import_batch_id',
        'row_number',
        'row_hash',
        'raw_data',
        'normalized_data',
        'validation_status',
        'errors',
        'warnings',
        'is_duplicate',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'raw_data' => 'array',
            'normalized_data' => 'array',
            'errors' => 'array',
            'warnings' => 'array',
            'is_duplicate' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
