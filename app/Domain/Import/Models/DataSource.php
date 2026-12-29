<?php

namespace App\Domain\Import\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataSource extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'source_type',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function importBatches(): HasMany
    {
        return $this->hasMany(ImportBatch::class, 'source_id');
    }
}
