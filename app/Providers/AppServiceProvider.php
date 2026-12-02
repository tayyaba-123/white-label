<?php

namespace App\Providers;

use App\Support\BrandingRepository;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BrandingRepository::class);
    }

    public function boot(): void
    {
        // Every page rendered for a tenant (including its login page) gets its branding.
        View::composer(
            ['components.tenant-layout', 'tenant.auth.*', 'tenant.suspended'],
            fn ($view) => $view->with('branding', $this->app->make(BrandingRepository::class)->current()),
        );
    }
}
