<?php

namespace App\Domain\Identity\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasUuids;

    public const SUPER_ADMIN = 'super_admin';

    public const ADMIN_BPKAD = 'admin_bpkad';

    public const OPERATOR_BPKAD = 'operator_bpkad';

    public const VERIFIKATOR = 'verifikator';

    public const PIMPINAN = 'pimpinan';

    public const OPERATOR_OPD = 'operator_opd';

    public const AUDITOR = 'auditor';

    public const PUBLIK = 'publik';

    protected $fillable = [
        'name',
        'display_name',
        'description',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user', 'role_id', 'user_id');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role', 'role_id', 'permission_id');
    }
}
