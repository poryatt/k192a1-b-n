<?php

namespace App\Providers;

use App\View\Composers\ShellComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Policies are discovered by convention (App\Models\X -> App\Policies\XPolicy).
     * New features must use inline throttle:<limit>,<minutes> middleware instead
     * of adding named limiters here.
     */
    public function boot(): void
    {
        RateLimiter::for('attendance-import', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('attendance-resolve', function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('attendance-admin', function (Request $request): Limit {
            return Limit::perMinute(20)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        View::composer('layouts.app', ShellComposer::class);
    }
}
