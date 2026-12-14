<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trust only configured reverse proxies (TRUSTED_PROXIES in .env). Trusting "*" lets any
        // client spoof X-Forwarded-For and bypass IP based rate limits.
        $trustedProxies = trim((string) env('TRUSTED_PROXIES', '127.0.0.1,::1'));
        $middleware->trustProxies(at: $trustedProxies === '*' ? '*' : array_filter(array_map('trim', explode(',', $trustedProxies))));

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Inertia: shares props with the Vue pages; frozen-account check runs first
        $middleware->web(append: [
            \App\Http\Middleware\EnsureAccountIsActive::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        // API: per-client rate limit (biometric device ingest)
        $middleware->api(append: [
            'throttle:api',
        ]);

        // Spatie Permission এর মিডলওয়্যারগুলো এখানে রেজিস্টার করুন
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();