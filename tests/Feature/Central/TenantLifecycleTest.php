<?php

namespace Tests\Feature\Central;

use App\Enums\TenantRole;
use App\Enums\TenantStatus;
use App\Http\Controllers\Central\TenantWizardController;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class TenantLifecycleTest extends TestCase
{
    protected function runWizard(array $overrides = []): void
    {
        $steps = array_replace_recursive([
            'details' => ['name' => 'Acme Inc.', 'id' => 'acme'],
            'domains' => ['subdomain' => 'acme', 'custom_domains' => "app.acme.test\ncrm.acme.test", 'primary_domain' => ''],
            'branding' => ['app_name' => 'Acme CRM', 'primary_color' => '#112233', 'accent_color' => '#445566', 'support_email' => 'help@acme.test'],
            'admin' => ['name' => 'Ada Admin', 'email' => 'ada@acme.test', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'],
        ], $overrides);

        $this->get($this->centralUrl('/admin/tenants/create'))->assertRedirect();

        foreach (array_keys(TenantWizardController::steps()) as $step) {
            $this->get($this->centralUrl("/admin/tenants/create/{$step}"))->assertOk();
            $this->post($this->centralUrl("/admin/tenants/create/{$step}"), $steps[$step])->assertSessionHasNoErrors();
        }
    }

    public function test_super_admin_creates_a_tenant_through_the_guided_flow(): void
    {
        $this->actingAs($this->superAdmin(), 'central');

        $this->runWizard();

        $tenant = Tenant::with('domains')->findOrFail('acme');
        $this->assertSame('Acme Inc.', $tenant->name);
        $this->assertSame(TenantStatus::Active, $tenant->status);
        $this->assertEqualsCanonicalizing(
            ['acme.platform.test', 'app.acme.test', 'crm.acme.test'],
            $tenant->domains->pluck('domain')->all(),
        );
        $this->assertSame('acme.platform.test', $tenant->primaryDomain()->domain);
        $this->assertFileExists(database_path($tenant->database()->getName()));

        $this->assertSame('Acme CRM', $tenant->branding->app_name);
        $this->assertSame('#112233', $tenant->branding->primary_color);
        $this->assertSame('help@acme.test', $tenant->branding->support_email);

        $admin = $tenant->run(fn () => User::where('email', 'ada@acme.test')->first());
        $this->assertNotNull($admin);
        $this->assertSame(TenantRole::Admin, $admin->role);

        // The new admin can log in on any of the tenant's domains.
        $this->post('http://app.acme.test/login', ['email' => 'ada@acme.test', 'password' => 'secret-pass'])
            ->assertRedirect('http://app.acme.test/dashboard');
    }

    public function test_wizard_steps_cannot_be_skipped(): void
    {
        $this->actingAs($this->superAdmin(), 'central');

        $this->get($this->centralUrl('/admin/tenants/create'));
        $this->get($this->centralUrl('/admin/tenants/create/admin'))
            ->assertRedirect($this->centralUrl('/admin/tenants/create/details'));
    }

    public function test_wizard_validates_tenant_id(): void
    {
        $this->actingAs($this->superAdmin(), 'central');
        $this->createTenant('taken');

        foreach (['Bad ID!', 'admin', 'taken', ''] as $id) {
            $this->post($this->centralUrl('/admin/tenants/create/details'), ['name' => 'X', 'id' => $id])
                ->assertSessionHasErrors('id');
        }
    }

    public function test_wizard_validates_domains(): void
    {
        $this->actingAs($this->superAdmin(), 'central');
        $this->createTenant('globex', [], ['app.globex.test']);

        $this->post($this->centralUrl('/admin/tenants/create/details'), ['name' => 'Acme', 'id' => 'acme']);

        $this->post($this->centralUrl('/admin/tenants/create/domains'), ['subdomain' => 'acme', 'custom_domains' => 'not a domain'])
            ->assertSessionHasErrors();
        $this->post($this->centralUrl('/admin/tenants/create/domains'), ['subdomain' => 'acme', 'custom_domains' => 'app.globex.test'])
            ->assertSessionHasErrors('domains.1');
        $this->post($this->centralUrl('/admin/tenants/create/domains'), ['subdomain' => 'acme', 'custom_domains' => 'platform.test'])
            ->assertSessionHasErrors('domains.1');
        $this->post($this->centralUrl('/admin/tenants/create/domains'), ['subdomain' => 'acme', 'primary_domain' => 'other.test'])
            ->assertSessionHasErrors('primary');
    }

    public function test_support_cannot_create_edit_suspend_or_delete_tenants(): void
    {
        $tenant = $this->createTenant('acme');
        $this->actingAs($this->supportAdmin(), 'central');

        $this->get($this->centralUrl('/admin/tenants'))->assertOk()->assertSee('Acme');
        $this->get($this->centralUrl('/admin/tenants/acme'))->assertOk()->assertDontSee('Edit details');

        $this->get($this->centralUrl('/admin/tenants/create'))->assertForbidden();
        $this->get($this->centralUrl('/admin/tenants/acme/edit'))->assertForbidden();
        $this->put($this->centralUrl('/admin/tenants/acme'), ['name' => 'Hacked'])->assertForbidden();
        $this->post($this->centralUrl('/admin/tenants/acme/suspend'))->assertForbidden();
        $this->delete($this->centralUrl('/admin/tenants/acme'), ['confirmation' => 'acme'])->assertForbidden();
        $this->post($this->centralUrl('/admin/tenants/acme/domains'), ['domain' => 'x.acme.test'])->assertForbidden();

        $this->assertSame('Acme', $tenant->fresh()->name);
    }

    public function test_super_admin_can_edit_tenant_details(): void
    {
        $this->createTenant('acme');
        $this->actingAs($this->superAdmin(), 'central');

        $this->put($this->centralUrl('/admin/tenants/acme'), ['name' => 'Acme Corporation'])
            ->assertRedirect($this->centralUrl('/admin/tenants/acme'));

        $this->assertSame('Acme Corporation', Tenant::find('acme')->name);
    }

    public function test_suspended_tenant_shows_suspended_page_and_blocks_login(): void
    {
        $tenant = $this->createTenant('acme');
        $user = $this->createTenantUser($tenant, TenantRole::Admin);
        $this->loginTenantUser($tenant, $user);

        $this->actingAs($this->superAdmin(), 'central');
        $this->post($this->centralUrl('/admin/tenants/acme/suspend'))->assertRedirect();
        $this->assertTrue($tenant->fresh()->isSuspended());

        $this->get($this->tenantUrl($tenant, '/dashboard'))->assertForbidden()->assertSee('suspended');
        $this->assertGuest('web');

        $this->get($this->tenantUrl($tenant, '/login'))->assertForbidden()->assertSee('suspended');
        $this->post($this->tenantUrl($tenant, '/login'), ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden();
        $this->assertGuest('web');

        $this->post($this->centralUrl('/admin/tenants/acme/reactivate'))->assertRedirect();
        $this->assertFalse($tenant->fresh()->isSuspended());
        $this->loginTenantUser($tenant, $user);
    }

    public function test_deleting_a_tenant_requires_confirmation_and_drops_its_database(): void
    {
        $tenant = $this->createTenant('acme');
        $database = database_path($tenant->database()->getName());
        $this->actingAs($this->superAdmin(), 'central');

        $this->get($this->centralUrl('/admin/tenants/acme/delete'))->assertOk()->assertSee('Type');

        $this->delete($this->centralUrl('/admin/tenants/acme'), ['confirmation' => 'wrong'])
            ->assertSessionHasErrors('confirmation');
        $this->assertNotNull(Tenant::find('acme'));

        $this->delete($this->centralUrl('/admin/tenants/acme'), ['confirmation' => 'acme'])
            ->assertRedirect($this->centralUrl('/admin/tenants'));

        $this->assertNull(Tenant::find('acme'));
        $this->assertFileDoesNotExist($database);
        $this->get($this->tenantUrl('acme', '/login'))->assertNotFound();
    }

    public function test_overview_lists_status_domains_user_count_with_search_and_filters(): void
    {
        $acme = $this->createTenant('acme', ['name' => 'Acme']);
        $this->createTenantUser($acme);
        $this->createTenantUser($acme);
        $this->createTenant('globex', ['name' => 'Globex', 'status' => TenantStatus::Suspended], ['app.globex.test']);
        $this->actingAs($this->supportAdmin(), 'central');

        $this->get($this->centralUrl('/admin/tenants'))
            ->assertOk()
            ->assertSee(['Acme', 'Globex', 'acme.platform.test', 'app.globex.test', 'Suspended'])
            ->assertViewHas('userCounts', fn ($counts) => $counts['acme'] === 2 && $counts['globex'] === 0);

        $this->get($this->centralUrl('/admin/tenants?search=app.globex'))->assertSee('Globex')->assertDontSee('acme.platform.test');
        $this->get($this->centralUrl('/admin/tenants?status=active'))->assertSee('Acme')->assertDontSee('app.globex.test');
    }
}
