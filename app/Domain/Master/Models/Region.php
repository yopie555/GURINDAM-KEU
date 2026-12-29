<?php

namespace App\Domain\Master\Models;

use App\Domain\Organization\Models\Opd;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasUuids;

    protected $fillable = [
        'code',
        'name',
        'province_name',
        'address',
        'website',
    ];

    public function opds(): HasMany
    {
        return $this->hasMany(Opd::class, 'region_id');
    }
}
