<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public const LAST_ACTIVITY_KEY = 'security.last_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->company_id === null && ! $request->routeIs('logout')) {
            abort(403, 'حساب کاربری به هیچ شرکتی متصل نیست.');
        }

        if ($user !== null && $user->hasRole('owner') && $request->hasSession()) {
            $timeoutMinutes = (int) config('security.privileged_idle_minutes', 30);
            $lastActivity = $request->session()->get(self::LAST_ACTIVITY_KEY);
            $now = now()->timestamp;

            if ($lastActivity !== null && ($now - (int) $lastActivity) >= $timeoutMinutes * 60) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return self::applyHeaders(redirect()->route('login')->withErrors([
                    'email' => 'نشست شما به دلیل بی‌فعالی طولانی بسته شد؛ دوباره وارد شوید.',
                ]));
            }

            $request->session()->put(self::LAST_ACTIVITY_KEY, $now);
        }

        if (! $request->isMethodSafe()) {
            $limit = (int) config('security.write_per_minute', 60);
            $key = $user !== null
                ? 'security:write:user:'.$user->id
                : 'security:write:ip:'.$request->ip();

            if (RateLimiter::tooManyAttempts($key, $limit)) {
                return self::applyHeaders(response()->view('errors.429', [], 429));
            }

            RateLimiter::hit($key, 60);
        }

        $response = $next($request);

        return self::applyHeaders($response);
    }

    public static function applyHeaders(Response $response): Response
    {
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        );

        return $response;
    }
}
