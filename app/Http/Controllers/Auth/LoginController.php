<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse|Response
    {
        $normalizedEmail = Str::lower(trim((string) $request->input('email')));
        $limiterKey = 'login:'.hash('sha256', $normalizedEmail);

        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            return response()->view('errors.429', [], 429);
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($limiterKey, 60);

            $known = User::query()->where('email', $normalizedEmail)->first();

            AuditLog::record(
                action: 'audit.login_failed',
                entityType: User::class,
                entityId: $known?->id,
                companyId: $known?->company_id,
                after: ['email_sha256' => hash('sha256', $normalizedEmail)],
                reason: 'invalid_credentials',
            );

            throw ValidationException::withMessages([
                'email' => 'ایمیل یا رمز عبور نادرست است.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            RateLimiter::hit($limiterKey, 60);

            AuditLog::record(
                action: 'audit.login_failed',
                entityType: User::class,
                entityId: $user->id,
                companyId: $user->company_id,
                after: ['email_sha256' => hash('sha256', $normalizedEmail)],
                reason: 'inactive_account',
            );

            throw ValidationException::withMessages([
                'email' => 'این حساب کاربری غیرفعال است. با مدیر سامانه تماس بگیرید.',
            ]);
        }

        RateLimiter::clear($limiterKey);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        AuditLog::record('auth.login', User::class, $user->id, $user->company_id);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            AuditLog::record('auth.logout', User::class, $user->id, $user->company_id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
