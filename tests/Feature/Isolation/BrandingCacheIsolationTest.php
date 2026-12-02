<?php

namespace Tests\Feature\Isolation;

use App\Models\Branding;
use App\Models\Tenant;
use App\Support\BrandingRepository;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BrandingCacheIsolationTest extends TestCase
{
    protected Tenant $acme;

    protected Tenant $globex;

    protected function setUp(): void
    {
        parent::setUp();

        $this->acme = $this->createTenant('acme');
        $this->globex = $this->createTenant('globex');

        Branding::create(['tenant_id' => 'acme', 'app_name' => 'Acme CRM', 'primary_color' => '#DC2626', 'accent_color' => '#F59E0B']);
        Branding::create(['tenant_id' => 'globex', 'app_name' => 'Globex Hub', 'primary_color' => '#059669', 'accent_color' => '#2563EB']);
    }

    public function test_each_tenant_has_its_own_cache_entry(): void
    {
        $this->get($this->tenantUrl($this->acme, '/login'))->assertSee('Acme CRM')->assertDontSee('Globex Hub');
        $this->get($this->tenantUrl($this->globex, '/login'))->assertSee('Globex Hub')->assertDontSee('Acme CRM');

        $this->assertSame('Acme CRM', Cache::get(BrandingRepository::cacheKey('acme'))['appName']);
        $this->assertSame('Globex Hub', Cache::get(BrandingRepository::cacheKey('globex'))['appName']);
    }

    public function test_saving_one_tenants_branding_only_clears_that_tenants_cache(): void
    {
        $repository = app(BrandingRepository::class);
        $repository->for('acme');
        $repository->for('globex');

        Branding::find('acme')->update(['app_name' => 'Acme Renamed']);

        $this->assertFalse(Cache::has(BrandingRepository::cacheKey('acme')));
        $this->assertTrue(Cache::has(BrandingRepository::cacheKey('globex')));

        $this->get($this->tenantUrl($this->acme, '/login'))->assertSee('Acme Renamed');
        $this->get($this->tenantUrl($this->globex, '/login'))->assertSee('Globex Hub')->assertDontSee('Acme Renamed');
    }

    public function test_stale_cache_of_one_tenant_never_leaks_into_another(): void
    {
        // Even if a cache entry is (wrongly) left around, it's keyed by tenant id.
        Cache::put(BrandingRepository::cacheKey('acme'), app(BrandingRepository::class)->for('acme')->toArray());

        $this->get($this->tenantUrl($this->globex, '/login'))
            ->assertSee('Globex Hub')
            ->assertSee('5 150 105', false)
            ->assertDontSee('220 38 38', false);
    }
}
