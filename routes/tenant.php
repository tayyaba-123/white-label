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

    // Consumes a central "log in as" link (stancl/tenancy impersonation token).
    Route::get('impersonate/{token}', [Tenant\ImpersonationController::class, 'consume'])
        ->middleware('throttle:30,1')
        ->name('impersonate');

    Route::middleware('auth.tenant')->group(function () {
        Route::post('logout', [Tenant\Auth\LoginController::class, 'destroy'])->name('logout');
        Route::post('impersonation/stop', [Tenant\ImpersonationController::class, 'stop'])->name('impersonation.stop');

        Route::get('dashboard', Tenant\DashboardController::class)->name('dashboard');

        Route::get('profile', [Tenant\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Tenant\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/email', [Tenant\ProfileController::class, 'updateEmail'])->name('profile.email');
        Route::put('profile/password', [Tenant\ProfileController::class, 'updatePassword'])->name('profile.password');

        Route::resource('users', Tenant\UserController::class)->except('show');
        Route::post('users/{user}/impersonate', [Tenant\ImpersonationController::class, 'start'])->name('users.impersonate');
        Route::get('audit', [Tenant\AuditLogController::class, 'index'])->name('audit.index');

        // Contacts CRM
        Route::resource('contacts', Tenant\ContactController::class);
        Route::post('contacts/{contact}/notes', [Tenant\NoteController::class, 'store'])->name('contacts.notes.store');
        Route::delete('contacts/{contact}/notes/{note}', [Tenant\NoteController::class, 'destroy'])
            ->scopeBindings()
            ->name('contacts.notes.destroy');
        Route::resource('tags', Tenant\TagController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('imports/template', [Tenant\ContactImportController::class, 'template'])->name('imports.template');
        Route::resource('imports', Tenant\ContactImportController::class)->only(['index', 'store', 'show']);
    });
});
