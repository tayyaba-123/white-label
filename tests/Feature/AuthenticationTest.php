<?php

namespace Tests\Feature;

use App\Enums\TenantRole;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_central_admin_can_log_in_and_out(): void
    {
        $admin = $this->superAdmin();

        $this->get($this->centralUrl('/admin'))->assertRedirect($this->centralUrl('/admin/login'));
        $this->get($this->centralUrl('/admin/login'))->assertOk()->assertSee('Central team sign in');

        $this->loginCentral($admin);
        $this->assertAuthenticatedAs($admin, 'central');

        $this->get($this->centralUrl('/admin'))->assertOk()->assertSee('Dashboard');

        $this->post($this->centralUrl('/admin/logout'))->assertRedirect($this->centralUrl('/admin/login'));
        $this->assertGuest('central');
    }

    public function test_central_login_rejects_bad_credentials(): void
    {
        $admin = $this->superAdmin();

        $this->post($this->centralUrl('/admin/login'), ['email' => $admin->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('central');
    }

    public function test_tenant_user_can_log_in_on_their_domain(): void
    {
        $tenant = $this->createTenant('acme');
        $user = $this->createTenantUser($tenant, TenantRole::Admin);

        $this->get($this->tenantUrl($tenant, '/dashboard'))->assertRedirect($this->tenantUrl($tenant, '/login'));

        $this->loginTenantUser($tenant, $user);
        $this->assertAuthenticatedAs($user, 'web');

        $this->get($this->tenantUrl($tenant, '/dashboard'))->assertOk()->assertSee($user->name);
    }

    public function test_tenant_credentials_do_not_work_on_the_central_login(): void
    {
        $tenant = $this->createTenant('acme');
        $user = $this->createTenantUser($tenant, TenantRole::Admin);

        $this->post($this->centralUrl('/admin/login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('central');
    }

    public function test_central_credentials_do_not_work_on_a_tenant_login(): void
    {
        $tenant = $this->createTenant('acme');
        $admin = $this->superAdmin();

        $this->post($this->tenantUrl($tenant, '/login'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_central_routes_are_not_reachable_on_tenant_domains(): void
    {
        $tenant = $this->createTenant('acme');

        $this->get($this->tenantUrl($tenant, '/admin/login'))->assertNotFound();
    }

    public function test_tenant_routes_are_not_reachable_on_central_domains(): void
    {
        $this->get($this->centralUrl('/login'))->assertNotFound();
        $this->get($this->centralUrl('/dashboard'))->assertNotFound();
    }

    public function test_unknown_domains_return_404(): void
    {
        $this->get('http://nobody.platform.test/login')->assertNotFound();
    }

    public function test_root_redirects_depending_on_host(): void
    {
        $tenant = $this->createTenant('acme');

        $this->get($this->centralUrl('/'))->assertRedirect($this->centralUrl('/admin'));
        $this->get($this->tenantUrl($tenant, '/'))->assertRedirect($this->tenantUrl($tenant, '/dashboard'));
    }
}
