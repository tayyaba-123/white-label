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

        // Guided tenant creation
        Route::get('tenants/create', [Central\TenantWizardController::class, 'start'])->name('tenants.create');
        Route::get('tenants/create/{step}', [Central\TenantWizardController::class, 'show'])->name('tenants.wizard.show');
        Route::post('tenants/create/{step}', [Central\TenantWizardController::class, 'store'])->name('tenants.wizard.store');

        // Tenant lifecycle
        Route::get('tenants', [Central\TenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/{tenant}', [Central\TenantController::class, 'show'])->name('tenants.show');
        Route::get('tenants/{tenant}/edit', [Central\TenantController::class, 'edit'])->name('tenants.edit');
        Route::put('tenants/{tenant}', [Central\TenantController::class, 'update'])->name('tenants.update');
        Route::post('tenants/{tenant}/suspend', [Central\TenantController::class, 'suspend'])->name('tenants.suspend');
        Route::post('tenants/{tenant}/reactivate', [Central\TenantController::class, 'reactivate'])->name('tenants.reactivate');
        Route::get('tenants/{tenant}/delete', [Central\TenantController::class, 'confirmDelete'])->name('tenants.delete');
        Route::delete('tenants/{tenant}', [Central\TenantController::class, 'destroy'])->name('tenants.destroy');

        // Domains
        Route::scopeBindings()->group(function () {
            Route::get('tenants/{tenant}/domains', [Central\DomainController::class, 'index'])->name('tenants.domains.index');
            Route::post('tenants/{tenant}/domains', [Central\DomainController::class, 'store'])->name('tenants.domains.store');
            Route::patch('tenants/{tenant}/domains/{domain}/primary', [Central\DomainController::class, 'primary'])->name('tenants.domains.primary');
            Route::delete('tenants/{tenant}/domains/{domain}', [Central\DomainController::class, 'destroy'])->name('tenants.domains.destroy');

            // White-label settings
            Route::get('tenants/{tenant}/branding', [Central\BrandingController::class, 'edit'])->name('tenants.branding.edit');
            Route::put('tenants/{tenant}/branding', [Central\BrandingController::class, 'update'])->name('tenants.branding.update');
            Route::get('tenants/{tenant}/links', [Central\TenantLinkController::class, 'index'])->name('tenants.links.index');
            Route::post('tenants/{tenant}/links', [Central\TenantLinkController::class, 'store'])->name('tenants.links.store');
            Route::put('tenants/{tenant}/links/{link}', [Central\TenantLinkController::class, 'update'])->name('tenants.links.update');
            Route::post('tenants/{tenant}/links/{link}/move', [Central\TenantLinkController::class, 'move'])->name('tenants.links.move');
            Route::delete('tenants/{tenant}/links/{link}', [Central\TenantLinkController::class, 'destroy'])->name('tenants.links.destroy');
        });

        // Tenant users + central impersonation
        Route::get('tenants/{tenant}/users', [Central\TenantUserController::class, 'index'])->name('tenants.users.index');
        Route::post('tenants/{tenant}/users/{user}/impersonate', [Central\TenantUserController::class, 'impersonate'])
            ->whereNumber('user')
            ->name('tenants.users.impersonate');

        // Audit log
        Route::get('impersonation-logs', [Central\ImpersonationLogController::class, 'index'])->name('impersonation-logs.index');
        Route::get('tenants/{tenant}/audit', [Central\ImpersonationLogController::class, 'tenant'])->name('tenants.audit');

        // Central team
        Route::resource('admins', Central\CentralAdminController::class)->except('show');
    });
});
