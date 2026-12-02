<?php

use App\Http\Middleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware as MiddlewareConfig;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (MiddlewareConfig $middleware) {
        $middleware->alias([
            'central' => Middleware\EnsureCentralDomain::class,
            'auth.central' => Middleware\AuthenticateCentral::class,
            'guest.central' => Middleware\RedirectIfCentralAuthenticated::class,
            'auth.tenant' => Middleware\AuthenticateTenant::class,
            'guest.tenant' => Middleware\RedirectIfTenantAuthenticated::class,
            'tenant.active' => Middleware\EnsureTenantIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
