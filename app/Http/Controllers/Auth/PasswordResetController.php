<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public function showForgotForm(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function sendResetLink(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now('Asia/Jakarta')]
            );

            AuditLogger::log('PASSWORD_RESET_REQUESTED', 'User', $user->id, null, [
                'email' => $user->email,
            ], null, $user);
        }

        $message = 'Jika email terdaftar, tautan reset kata sandi telah diproses.';

        if ($request->is('api/*')) {
            return ApiResponse::success(null, $message);
        }

        return back()->with('success', $message);
    }

    public function showResetForm(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        $user = User::where('email', $data['email'])->first();

        if (! $record || ! $user || ! Hash::check($data['token'], $record->token)) {
            $msg = 'Token reset kata sandi tidak valid atau telah kedaluwarsa.';
            if ($request->is('api/*')) {
                return ApiResponse::error($msg, 422, ['email' => [$msg]]);
            }

            return back()->withErrors(['email' => $msg]);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

        AuditLogger::log('PASSWORD_RESET_COMPLETED', 'User', $user->id, null, [
            'email' => $user->email,
        ], null, $user);

        if ($request->is('api/*')) {
            return ApiResponse::success(null, 'Kata sandi berhasil diperbarui.');
        }

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diperbarui. Silakan login.');
    }
}
