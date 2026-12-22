<?php

use App\Http\Middleware\AssignRequestContext;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->web(
            append: [SecurityHeaders::class],
            prepend: [AssignRequestContext::class],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            $isDomain = str_starts_with($e::class, 'App\\Exceptions\\Payroll\\')
                || str_starts_with($e::class, 'App\\Exceptions\\Rules\\')
                || str_starts_with($e::class, 'App\\Exceptions\\Time\\');

            if (! $isDomain) {
                return null;
            }

            $correlationId = AssignRequestContext::correlationId($request);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'code' => 'E-DOMAIN',
                    'correlation_id' => $correlationId,
                ], 422);
            }

            return back()->withErrors([
                'domain' => $e->getMessage(),
            ]);
        });

        $exceptions->respond(function (Response $response, Throwable $e, Request $request): Response {
            if ($request->attributes->has(AssignRequestContext::ATTRIBUTE)) {
                $response->headers->set(
                    AssignRequestContext::HEADER,
                    AssignRequestContext::correlationId($request),
                );
            }

            return SecurityHeaders::applyHeaders($response);
        });
    })->create();
