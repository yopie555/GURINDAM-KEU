<?php

namespace App\Models;

use App\Domain\Identity\Models\Role;
use App\Domain\Organization\Models\Opd;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }

    public function opds(): BelongsToMany
    {
        return $this->belongsToMany(Opd::class, 'user_opd_access', 'user_id', 'opd_id');
    }

    public function hasRole(string|array $roles): bool
    {
        $names = $this->roles->pluck('name')->all();

        foreach ((array) $roles as $role) {
            if (in_array($role, $names, true)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    public function hasGlobalOpdAccess(): bool
    {
        return $this->hasRole([
            Role::SUPER_ADMIN,
            Role::ADMIN_BPKAD,
            Role::OPERATOR_BPKAD,
            Role::VERIFIKATOR,
            Role::PIMPINAN,
            Role::AUDITOR,
        ]);
    }

    /**
     * Returns null when user has global OPD access across the Pemda,
     * or an array of OPD UUIDs when scoped to specific OPDs.
     *
     * @return array<int, string>|null
     */
    public function allowedOpdIds(): ?array
    {
        if ($this->hasGlobalOpdAccess()) {
            return null;
        }

        return $this->opds()->pluck('opd.id')->all();
    }

    public function canAccessOpd(string $opdId): bool
    {
        $allowed = $this->allowedOpdIds();

        return $allowed === null || in_array($opdId, $allowed, true);
    }

    public function getAllPermissions(): Collection
    {
        return $this->roles()
            ->with('permissions')
            ->get()
            ->pluck('permissions')
            ->flatten()
            ->pluck('name')
            ->unique()
            ->values();
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->getAllPermissions()->contains($permission);
    }
}
