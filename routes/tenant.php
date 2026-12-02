<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant routes (acme.platform.test, app.acme.test, ...)
|--------------------------------------------------------------------------
|
| These routes are identified by domain and run with the tenant's database.
| "/" is handled by HomeController in routes/web.php.
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'tenant.active',
])->name('tenant.')->group(function () {
    Route::middleware('guest.tenant')->group(function () {
        Route::get('login', [Tenant\Auth\LoginController::class, 'create'])->name('login');
        Route::post('login', [Tenant\Auth\LoginController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('login.store');
    });

    Route::middleware('auth.tenant')->group(function () {
        Route::post('logout', [Tenant\Auth\LoginController::class, 'destroy'])->name('logout');

        Route::get('dashboard', Tenant\DashboardController::class)->name('dashboard');
    });
});
