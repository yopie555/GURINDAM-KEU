<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error('Autentikasi diperlukan.', 401);
            }

            return redirect()->route('login');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return ApiResponse::error('Anda tidak memiliki hak akses untuk operasi ini.', 403);
        }

        abort(403, 'Anda tidak memiliki hak akses untuk operasi ini.');
    }
}
