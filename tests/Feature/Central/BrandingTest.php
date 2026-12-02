<?php

namespace Tests\Feature\Central;

use App\Enums\TenantRole;
use App\Models\Branding;
use App\Models\TenantLink;
use App\Support\BrandingRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    protected function brandingPayload(array $overrides = []): array
    {
        return array_merge([
            'app_name' => 'Acme CRM',
            'primary_color' => '#112233',
            'accent_color' => '#AABBCC',
            'support_email' => 'help@acme.test',
        ], $overrides);
    }

    public function test_super_admin_saves_branding_with_logo_and_favicon(): void
    {
        Storage::fake('public');
        $tenant = $this->createTenant('acme');
        $this->actingAs($this->superAdmin(), 'central');

        $this->get($this->centralUrl('/admin/tenants/acme/branding'))->assertOk();

        $this->put($this->centralUrl('/admin/tenants/acme/branding'), $this->brandingPayload([
            'logo' => UploadedFile::fake()->image('logo.png', 200, 50),
            'favicon' => UploadedFile::fake()->image('favicon.png', 32, 32),
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $branding = Branding::find('acme');
        $this->assertSame('Acme CRM', $branding->app_name);
        $this->assertSame('#112233', $branding->primary_color);
        Storage::disk('public')->assertExists($branding->logo_path);
        Storage::disk('public')->assertExists($branding->favicon_path);
        $this->assertStringStartsWith('branding/acme/', $branding->logo_path);

        // Removing the logo deletes the file.
        $logo = $branding->logo_path;
        $this->put($this->centralUrl('/admin/tenants/acme/branding'), $this->brandingPayload(['remove_logo' => '1']));
        $this->assertNull($branding->fresh()->logo_path);
        Storage::disk('public')->assertMissing($logo);
    }

    public function test_branding_is_validated(): void
    {
        $this->createTenant('acme');
        $this->actingAs($this->superAdmin(), 'central');

        $this->put($this->centralUrl('/admin/tenants/acme/branding'), $this->brandingPayload([
            'primary_color' => 'red',
            'support_email' => 'nope',
            'logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
        ]))->assertSessionHasErrors(['primary_color', 'support_email', 'logo']);
    }

    public function test_support_can_view_but_not_change_branding_or_links(): void
    {
        $this->createTenant('acme');
        $this->actingAs($this->supportAdmin(), 'central');

        $this->get($this->centralUrl('/admin/tenants/acme/branding'))->assertOk()->assertDontSee('Save branding');
        $this->put($this->centralUrl('/admin/tenants/acme/branding'), $this->brandingPayload())->assertForbidden();
        $this->post($this->centralUrl('/admin/tenants/acme/links'), [
            'location' => 'sidebar', 'label' => 'Docs', 'url' => 'https://docs.test',
        ])->assertForbidden();
    }

    public function test_branding_is_applied_to_tenant_login_and_app_pages(): void
    {
        $tenant = $this->createTenant('acme', [], ['app.acme.test']);
        $user = $this->createTenantUser($tenant, TenantRole::Admin);
        Branding::create(['tenant_id' => 'acme', 'app_name' => 'Acme CRM', 'primary_color' => '#112233', 'accent_color' => '#AABBCC', 'support_email' => 'help@acme.test', 'logo_path' => 'branding/acme/logo-x.png']);
        $tenant->links()->create(['location' => 'sidebar', 'label' => 'Knowledge base', 'url' => 'https://kb.acme.test', 'icon' => 'book', 'position' => 1]);
        $tenant->links()->create(['location' => 'footer', 'label' => 'Privacy policy', 'url' => 'https://acme.test/privacy', 'position' => 1]);

        foreach (['http://acme.platform.test/login', 'http://app.acme.test/login'] as $loginUrl) {
            $this->get($loginUrl)
                ->assertOk()
                ->assertSee('Acme CRM')
                ->assertSee('--brand-primary: 17 34 51;', false)
                ->assertSee('/storage/branding/acme/logo-x.png', false)
                ->assertSee('Privacy policy')
                ->assertSee('help@acme.test');
        }

        $this->loginTenantUser($tenant, $user);
        $this->get($this->tenantUrl($tenant, '/dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard · Acme CRM</title>', false)
            ->assertSee('Knowledge base')
            ->assertSee('https://kb.acme.test')
            ->assertSee('Privacy policy');
    }

    public function test_tenant_without_branding_uses_defaults(): void
    {
        $this->createTenant('acme', ['name' => 'Acme Inc']);

        $this->get($this->tenantUrl('acme', '/login'))
            ->assertOk()
            ->assertSee('Acme Inc')
            ->assertSee('--brand-primary: 79 70 229;', false);
    }

    public function test_branding_is_cached_and_cleared_when_saved(): void
    {
        $this->createTenant('acme');
        Branding::create(['tenant_id' => 'acme', 'app_name' => 'Old Name', 'primary_color' => '#111111', 'accent_color' => '#222222']);
        $key = BrandingRepository::cacheKey('acme');

        $this->get($this->tenantUrl('acme', '/login'))->assertSee('Old Name');
        $this->assertTrue(Cache::has($key));

        // While cached, the database is not consulted again.
        Branding::query()->where('tenant_id', 'acme')->update(['app_name' => 'Sneaky Update']);
        $this->get($this->tenantUrl('acme', '/login'))->assertSee('Old Name');

        $this->actingAs($this->superAdmin(), 'central');
        $this->put($this->centralUrl('/admin/tenants/acme/branding'), $this->brandingPayload(['app_name' => 'New Name']));
        $this->assertFalse(Cache::has($key));

        $this->get($this->tenantUrl('acme', '/login'))->assertSee('New Name')->assertDontSee('Old Name');
    }

    public function test_link_changes_clear_the_cache(): void
    {
        $tenant = $this->createTenant('acme');
        $this->actingAs($this->superAdmin(), 'central');
        $this->get($this->tenantUrl('acme', '/login'));
        $this->assertTrue(Cache::has(BrandingRepository::cacheKey('acme')));

        $this->post($this->centralUrl('/admin/tenants/acme/links'), [
            'location' => 'footer', 'label' => 'Terms', 'url' => 'https://acme.test/terms',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(Cache::has(BrandingRepository::cacheKey('acme')));
        $this->get($this->tenantUrl('acme', '/login'))->assertSee('Terms');
    }

    public function test_links_are_validated_and_can_be_reordered(): void
    {
        $tenant = $this->createTenant('acme');
        $this->actingAs($this->superAdmin(), 'central');

        $this->post($this->centralUrl('/admin/tenants/acme/links'), [
            'location' => 'sidebar', 'label' => 'Bad', 'url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('url');

        foreach (['First', 'Second', 'Third'] as $label) {
            $this->post($this->centralUrl('/admin/tenants/acme/links'), [
                'location' => 'sidebar', 'label' => $label, 'url' => '/contacts', 'icon' => 'star',
            ])->assertSessionHasNoErrors();
        }

        $third = TenantLink::where('label', 'Third')->first();
        $this->post($this->centralUrl("/admin/tenants/acme/links/{$third->id}/move"), ['direction' => 'up']);

        $this->assertSame(['First', 'Third', 'Second'], $tenant->links()->pluck('label')->all());
    }

    public function test_links_of_another_tenant_cannot_be_edited(): void
    {
        $this->createTenant('acme');
        $globex = $this->createTenant('globex');
        $link = $globex->links()->create(['location' => 'footer', 'label' => 'Globex', 'url' => '/x', 'position' => 1]);
        $this->actingAs($this->superAdmin(), 'central');

        $this->delete($this->centralUrl("/admin/tenants/acme/links/{$link->id}"))->assertNotFound();
        $this->assertNotNull($link->fresh());
    }
}
