<?php

use App\Http\Controllers\Central;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Central routes (platform.test/admin/...)
|--------------------------------------------------------------------------
|
| Every central route lives under /admin and is restricted to the central
| domains by the "central" middleware. Tenant routes live in routes/tenant.php.
|
*/

Route::get('/', HomeController::class)->name('home');

Route::middleware('central')->prefix('admin')->name('central.')->group(function () {
    Route::middleware('guest.central')->group(function () {
        Route::get('login', [Central\Auth\LoginController::class, 'create'])->name('login');
        Route::post('login', [Central\Auth\LoginController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('login.store');
    });

    Route::middleware('auth.central')->group(function () {
        Route::post('logout', [Central\Auth\LoginController::class, 'destroy'])->name('logout');

        Route::get('/', Central\DashboardController::class)->name('dashboard');
    });
});
