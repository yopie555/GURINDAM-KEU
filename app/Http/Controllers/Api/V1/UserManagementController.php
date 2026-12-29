<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function indexUsers(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $users = User::query()
            ->with(['roles:id,name,display_name', 'opds:id,code,name'])
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $request->string('role'))))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('name', 'ilike', $s)->orWhere('email', 'ilike', $s));
            })
            ->orderBy('name')
            ->paginate($perPage);

        return ApiResponse::success($users, 'Daftar pengguna berhasil diambil');
    }

    public function storeUser(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'is_active' => ['boolean'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['uuid', 'exists:roles,id'],
            'opd_ids' => ['nullable', 'array'],
            'opd_ids.*' => ['uuid', 'exists:opd,id'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_active' => $data['is_active'] ?? true,
        ]);

        $user->roles()->sync($data['role_ids']);
        $user->opds()->sync($data['opd_ids'] ?? []);

        AuditLogger::log('USER_CREATED', 'User', $user->id, null, [
            'email' => $user->email,
            'role_ids' => $data['role_ids'],
            'opd_ids' => $data['opd_ids'] ?? [],
        ], null, $request->user());

        return ApiResponse::success($user->load(['roles', 'opds']), 'Pengguna berhasil dibuat', 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::min(8)],
            'is_active' => ['boolean'],
            'role_ids' => ['sometimes', 'array', 'min:1'],
            'role_ids.*' => ['uuid', 'exists:roles,id'],
            'opd_ids' => ['sometimes', 'array'],
            'opd_ids.*' => ['uuid', 'exists:opd,id'],
        ]);

        // Prevent self-deactivation lock-out (Sprint 0 #9)
        if ($request->user()->id === $user->id && array_key_exists('is_active', $data) && ! $data['is_active']) {
            return ApiResponse::error('Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.', 422, [
                'is_active' => ['Akun yang sedang login tidak dapat dinonaktifkan sendiri.'],
            ]);
        }

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('id')->all(),
            'opds' => $user->opds->pluck('id')->all(),
        ];

        $updates = collect($data)->only(['name', 'email', 'is_active'])->all();
        if (! empty($data['password'])) {
            $updates['password'] = Hash::make($data['password']);
        }
        $user->update($updates);

        if (isset($data['role_ids'])) {
            $user->roles()->sync($data['role_ids']);
        }
        if (array_key_exists('opd_ids', $data)) {
            $user->opds()->sync($data['opd_ids'] ?? []);
        }

        $after = [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles()->pluck('roles.id')->all(),
            'opds' => $user->opds()->pluck('opd.id')->all(),
        ];

        AuditLogger::log('USER_UPDATED', 'User', $user->id, $before, $after, null, $request->user());

        return ApiResponse::success($user->fresh(['roles', 'opds']), 'Pengguna berhasil diperbarui');
    }

    public function roles(): JsonResponse
    {
        return ApiResponse::success(Role::with('permissions:id,name,group_name,description')->orderBy('name')->get(), 'Daftar peran berhasil diambil');
    }

    public function storeRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['uuid', 'exists:permissions,id'],
        ]);

        $slug = Str::slug($data['display_name'], '_');
        if (Role::where('name', $slug)->exists()) {
            return ApiResponse::error('Peran dengan nama tersebut sudah terdaftar.', 422, [
                'display_name' => ['Nama peran sudah digunakan.'],
            ]);
        }

        $role = Role::create([
            'name' => $slug,
            'display_name' => $data['display_name'],
            'description' => $data['description'] ?? null,
        ]);
        $role->permissions()->sync($data['permission_ids'] ?? []);

        AuditLogger::log('ROLE_CREATED', 'Role', $role->id, null, $role->toArray(), null, $request->user());

        return ApiResponse::success($role->load('permissions'), 'Peran baru berhasil dibuat', 201);
    }

    public function permissions(): JsonResponse
    {
        return ApiResponse::success(Permission::orderBy('group_name')->orderBy('name')->get(), 'Daftar permission berhasil diambil');
    }

    public function updateRolePermissions(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'display_name' => ['sometimes', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['uuid', 'exists:permissions,id'],
        ]);

        $before = $role->permissions()->pluck('permissions.id')->all();
        if (isset($data['display_name']) || array_key_exists('description', $data)) {
            $role->update(collect($data)->only(['display_name', 'description'])->all());
        }
        $role->permissions()->sync($data['permission_ids']);

        AuditLogger::log('ROLE_PERMISSIONS_UPDATED', 'Role', $role->id, ['permission_ids' => $before], ['permission_ids' => $data['permission_ids']], null, $request->user());

        return ApiResponse::success($role->fresh('permissions'), 'Hak akses peran berhasil diperbarui');
    }

    public function settings(): JsonResponse
    {
        return ApiResponse::success(SystemSetting::orderBy('key')->get(), 'Pengaturan sistem berhasil diambil');
    }

    public function updateSetting(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120'],
            'value' => ['nullable'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $before = SystemSetting::getValue($data['key']);
        $setting = SystemSetting::setValue($data['key'], $data['value'], $data['description'] ?? null);

        AuditLogger::log('SYSTEM_SETTING_UPDATED', 'SystemSetting', $setting->id, ['value' => $before], ['value' => $setting->value], null, $request->user());

        return ApiResponse::success($setting, 'Pengaturan sistem berhasil disimpan');
    }
}
