<?php

namespace App\Http\Middleware;

use App\Domain\Master\Models\Region;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $region = null;
        try {
            $region = Region::first(['id', 'code', 'name', 'province_name', 'address']);
        } catch (\Throwable) {
            // Safe fallback before migrations/seeding
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'roles' => $user->roles->pluck('name')->values()->all(),
                    'role_labels' => $user->roles->pluck('display_name')->values()->all(),
                    'permissions' => $user->getAllPermissions()->values()->all(),
                    'allowed_opd_ids' => $user->allowedOpdIds(),
                    'has_global_opd_access' => $user->hasGlobalOpdAccess(),
                ] : null,
            ],
            'app' => [
                'name' => config('app.name', 'GURINDAM-KEU'),
                'simulation_mode' => (bool) env('APP_SIMULATION_MODE', true),
                'is_local' => app()->isLocal(),
                'timezone' => config('app.timezone', 'Asia/Jakarta'),
                'region' => $region,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
        ];
    }
}
