<?php

namespace Tests\Feature\Isolation;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class SessionIsolationTest extends TestCase
{
    protected Tenant $acme;

    protected Tenant $globex;

    protected User $acmeUser;

    protected User $globexUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->acme = $this->createTenant('acme');
        $this->globex = $this->createTenant('globex');

        // Both users get id 1 in their own database: the worst case for session leakage.
        $this->acmeUser = $this->createTenantUser($this->acme, TenantRole::Admin);
        $this->globexUser = $this->createTenantUser($this->globex, TenantRole::Admin);
        $this->assertSame($this->acmeUser->id, $this->globexUser->id);
    }

    public function test_a_tenant_session_does_not_authenticate_on_another_tenant(): void
    {
        $this->loginTenantUser($this->acme, $this->acmeUser);
        $this->get($this->tenantUrl($this->acme, '/dashboard'))->assertOk();

        $this->get($this->tenantUrl($this->globex, '/dashboard'))
            ->assertRedirect($this->tenantUrl($this->globex, '/login'));
        $this->assertGuest('web');
    }

    public function test_a_central_session_does_not_reach_a_tenant_dashboard(): void
    {
        $this->loginCentral($this->superAdmin());

        $this->get($this->tenantUrl($this->acme, '/dashboard'))
            ->assertRedirect($this->tenantUrl($this->acme, '/login'));
        $this->assertGuest('web');
    }

    public function test_a_tenant_session_does_not_reach_the_central_admin(): void
    {
        $this->loginTenantUser($this->acme, $this->acmeUser);

        $this->get($this->centralUrl('/admin'))->assertRedirect($this->centralUrl('/admin/login'));
        $this->assertGuest('central');

        // And the central admin doesn't exist at all on tenant hosts.
        $this->get($this->tenantUrl($this->acme, '/admin'))->assertNotFound();
        $this->get($this->tenantUrl($this->acme, '/admin/login'))->assertNotFound();
    }

    public function test_guards_are_independent(): void
    {
        $admin = $this->superAdmin();
        $this->loginCentral($admin);
        $this->loginTenantUser($this->acme, $this->acmeUser);

        // Logging out of the tenant leaves the central session untouched and vice versa.
        $this->post($this->tenantUrl($this->acme, '/logout'));
        $this->get($this->centralUrl('/admin'))->assertOk();

        $this->get($this->tenantUrl($this->acme, '/dashboard'))->assertRedirect($this->tenantUrl($this->acme, '/login'));
    }

    public function test_suspending_a_tenant_ends_its_users_sessions(): void
    {
        $this->loginTenantUser($this->acme, $this->acmeUser);
        $this->actingAs($this->superAdmin(), 'central')
            ->post($this->centralUrl('/admin/tenants/acme/suspend'))
            ->assertRedirect();

        $this->get($this->tenantUrl($this->acme, '/dashboard'))->assertForbidden()->assertSee('suspended');
        $this->assertGuest('web');

        // The other tenant is unaffected.
        $this->loginTenantUser($this->globex, $this->globexUser);
        $this->get($this->tenantUrl($this->globex, '/dashboard'))->assertOk();
    }
}
