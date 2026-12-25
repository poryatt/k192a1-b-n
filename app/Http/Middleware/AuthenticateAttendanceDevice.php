<?php

namespace App\Http\Middleware;

use App\Services\Attendance\DeviceTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Device authentication by bearer token. Never logs a user in or starts a session.
 */
class AuthenticateAttendanceDevice
{
    public const MESSAGE = 'توکن دستگاه معتبر نیست.';

    public function __construct(private readonly DeviceTokenService $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        $plain = (string) ($request->bearerToken() ?: $request->header('X-Device-Token', ''));

        try {
            $token = $plain === '' ? null : $this->tokens->verify($plain);
        } catch (Throwable $e) {
            // Class name only: a query exception message would carry the token hash.
            Log::warning('attendance device verification failed', ['exception' => $e::class]);
            $token = null;
        }

        if ($token === null) {
            return response()->json(['message' => self::MESSAGE], 401, [
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ], JSON_UNESCAPED_UNICODE);
        }

        $request->attributes->set('attendance_device_token', $token);
        $request->attributes->set('attendance_device_company_id', $token->company_id);

        return $next($request);
    }
}
