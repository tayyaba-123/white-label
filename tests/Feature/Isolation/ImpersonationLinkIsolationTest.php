<?php

namespace Tests\Feature\Isolation;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Stancl\Tenancy\Database\Models\ImpersonationToken;
use Tests\TestCase;

class ImpersonationLinkIsolationTest extends TestCase
{
    protected Tenant $acme;

    protected Tenant $globex;

    protected User $acmeAdmin;

    protected User $acmeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->acme = $this->createTenant('acme');
        $this->globex = $this->createTenant('globex');
        $this->acmeAdmin = $this->createTenantUser($this->acme, TenantRole::Admin, ['name' => 'Acme Admin']);
        $this->acmeUser = $this->createTenantUser($this->acme, TenantRole::User, ['name' => 'Acme User']);
        $this->createTenantUser($this->globex, TenantRole::Admin, ['name' => 'Globex Admin']);
        $this->createTenantUser($this->globex, TenantRole::User, ['name' => 'Globex User']);
    }

    protected function issueLink(User $user): string
    {
        $this->actingAs($this->supportAdmin(), 'central');

        $link = $this->post($this->centralUrl("/admin/tenants/acme/users/{$user->id}/impersonate"))
            ->assertRedirect()
            ->headers->get('Location');

        $this->app['auth']->guard('central')->logout();

        return $link;
    }

    public function test_link_only_works_on_the_tenant_it_was_issued_for(): void
    {
        $link = $this->issueLink($this->acmeUser);
        $token = basename(parse_url($link, PHP_URL_PATH));

        $this->assertStringStartsWith('http://acme.platform.test/impersonate/', $link);

        $this->get($this->tenantUrl($this->globex, "/impersonate/{$token}"))->assertForbidden();
        $this->assertGuest('web');
        $this->get($this->tenantUrl($this->globex, '/dashboard'))->assertRedirect($this->tenantUrl($this->globex, '/login'));

        // The token is still valid for its own tenant afterwards.
        $this->get($link)->assertRedirect($this->tenantUrl($this->acme, '/dashboard'));
        $this->assertAuthenticatedAs($this->acmeUser, 'web');
    }

    public function test_link_only_logs_in_the_user_it_was_issued_for(): void
    {
        $link = $this->issueLink($this->acmeUser);

        $this->get($link);

        $this->assertAuthenticatedAs($this->acmeUser, 'web');
        $this->get($this->tenantUrl($this->acme, '/dashboard'))->assertSee('Acme User')->assertDontSee('You are impersonating Acme Admin');
        $this->assertSame((string) $this->acmeUser->id, (string) auth('web')->id());
    }

    public function test_link_cannot_be_reused_or_used_on_the_central_domain(): void
    {
        $link = $this->issueLink($this->acmeUser);
        $token = basename(parse_url($link, PHP_URL_PATH));

        $this->get($this->centralUrl("/impersonate/{$token}"))->assertNotFound();
        $this->assertSame(1, ImpersonationToken::count());

        $this->get($link)->assertRedirect();
        $this->post($this->tenantUrl($this->acme, '/impersonation/stop'));

        $this->get($link)->assertForbidden();
        $this->assertSame(0, ImpersonationToken::count());
    }

    public function test_tenant_admin_cannot_impersonate_users_of_another_tenant(): void
    {
        $this->loginTenantUser($this->acme, $this->acmeAdmin);

        // User #4 exists only in Globex's database.
        $this->post($this->tenantUrl($this->acme, '/users/4/impersonate'))->assertNotFound();
        $this->assertAuthenticatedAs($this->acmeAdmin, 'web');
    }
}
