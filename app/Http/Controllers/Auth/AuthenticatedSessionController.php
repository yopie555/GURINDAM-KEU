<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.";

            AuditLogger::log('LOGIN_RATE_LIMITED', 'User', null, null, [
                'email' => $credentials['email'],
            ]);

            if ($request->is('api/*')) {
                return ApiResponse::error($message, 429);
            }

            throw ValidationException::withMessages(['email' => [$message]]);
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], (bool) ($credentials['remember'] ?? false))) {
            RateLimiter::hit($throttleKey, 60);

            AuditLogger::log('LOGIN_FAILED', 'User', null, null, [
                'email' => $credentials['email'],
            ]);

            if ($request->is('api/*')) {
                return ApiResponse::error('Email atau kata sandi tidak valid.', 422, [
                    'email' => ['Email atau kata sandi tidak valid.'],
                ]);
            }

            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi tidak valid.'],
            ]);
        }

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            AuditLogger::log('LOGIN_BLOCKED_INACTIVE', 'User', $user->id, null, [
                'email' => $user->email,
            ], null, $user);

            if ($request->is('api/*')) {
                return ApiResponse::error('Akun pengguna dinonaktifkan.', 403);
            }

            throw ValidationException::withMessages([
                'email' => ['Akun Anda dinonaktifkan. Hubungi administrator.'],
            ]);
        }

        RateLimiter::clear($throttleKey);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        AuditLogger::log('LOGIN_SUCCESS', 'User', $user->id, null, [
            'email' => $user->email,
        ], null, $user);

        if ($request->is('api/*')) {
            return ApiResponse::success([
                'user' => $this->formatUser($user),
            ], 'Login berhasil');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success($this->formatUser($user), 'Profil pengguna berhasil diambil');
    }

    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if ($user) {
            AuditLogger::log('LOGOUT', 'User', $user->id, null, [
                'email' => $user->email,
            ], null, $user);
        }

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->is('api/*')) {
            return ApiResponse::success(null, 'Logout berhasil');
        }

        return redirect()->route('public.overview');
    }

    private function formatUser($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('name')->values()->all(),
            'permissions' => $user->getAllPermissions()->values()->all(),
            'allowed_opd_ids' => $user->allowedOpdIds(),
        ];
    }
}
