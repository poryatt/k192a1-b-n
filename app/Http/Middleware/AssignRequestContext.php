<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestContext
{
    public const HEADER = 'X-Request-Id';

    public const ATTRIBUTE = 'correlation_id';

    public const PATTERN = '/^[A-Za-z0-9._-]{8,64}$/';

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = self::correlationId($request);

        Log::withContext(['request_id' => $correlationId]);

        config([
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.secure' => (bool) config('session.secure') || $request->isSecure(),
        ]);

        $response = $next($request);
        $response->headers->set(self::HEADER, $correlationId);

        return $response;
    }

    public static function correlationId(?Request $request = null): string
    {
        $request ??= request();

        $existing = $request->attributes->get(self::ATTRIBUTE);

        if (is_string($existing) && preg_match(self::PATTERN, $existing) === 1) {
            return $existing;
        }

        $header = $request->headers->get(self::HEADER);

        $correlationId = is_string($header) && preg_match(self::PATTERN, $header) === 1
            ? $header
            : (string) Str::uuid();

        $request->attributes->set(self::ATTRIBUTE, $correlationId);

        return $correlationId;
    }
}
