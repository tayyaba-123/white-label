<?php

namespace Tests\Feature\Central;

use App\Enums\TenantRole;
use App\Enums\TenantStatus;
use App\Models\CentralAdmin;
use App\Models\ImpersonationLog;
use App\Models\Tenant;
use App\Models\User;
use Stancl\Tenancy\Database\Models\ImpersonationToken;
use Tests\TestCase;

class CentralImpersonationTest extends TestCase
{
    protected Tenant $tenant;

    protected User $tenantAdmin;

    protected User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('acme');
        $this->tenantAdmin = $this->createTenantUser($this->tenant, TenantRole::Admin, ['name' => 'Tina Admin']);
        $this->member = $this->createTenantUser($this->tenant, TenantRole::User, ['name' => 'Uma User']);
    }

    /**
     * Start an impersonation from the central admin and return the tenant link.
     */
    protected function startImpersonation(CentralAdmin $admin, User $target, ?Tenant $tenant = null): string
    {
        $tenant ??= $this->tenant;
        $this->actingAs($admin, 'central');

        $response = $this->post($this->centralUrl("/admin/tenants/{$tenant->id}/users/{$target->id}/impersonate"));
        $response->assertRedirect();

        $url = $response->headers->get('Location');
        $this->assertStringStartsWith("http://{$tenant->id}.platform.test/impersonate/", $url);

        return $url;
    }

    public function test_support_lists_tenant_users_with_log_in_as(): void
    {
        $this->actingAs($this->supportAdmin(), 'central');

        $this->get($this->centralUrl('/admin/tenants/acme/users'))
            ->assertOk()
            ->assertSee(['Tina Admin', 'Uma User', 'Log in as']);
    }

    public function test_central_admin_logs_in_as_a_tenant_user(): void
    {
        $support = $this->supportAdmin(['name' => 'Sam Support']);
        $link = $this->startImpersonation($support, $this->tenantAdmin);

        $this->get($link)->assertRedirect($this->tenantUrl($this->tenant, '/dashboard'));
        $this->assertAuthenticatedAs($this->tenantAdmin, 'web');

        $this->get($this->tenantUrl($this->tenant, '/dashboard'))
            ->assertOk()
            ->assertSee('You are impersonating')
            ->assertSee('Tina Admin')
            ->assertSee('Stop impersonating');

        // The banner is persistent across pages.
        $this->get($this->tenantUrl($this->tenant, '/contacts'))->assertSee('You are impersonating');

        $log = ImpersonationLog::sole();
        $this->assertSame('central', $log->context);
        $this->assertSame('acme', $log->tenant_id);
        $this->assertSame('central_admin', $log->impersonator_type);
        $this->assertSame($support->id, $log->impersonator_id);
        $this->assertSame('Sam Support', $log->impersonator_name);
        $this->assertSame($this->tenantAdmin->id, $log->impersonated_user_id);
        $this->assertNotNull($log->started_at);
        $this->assertNull($log->ended_at);
    }

    public function test_links_are_single_use(): void
    {
        $link = $this->startImpersonation($this->superAdmin(), $this->member);

        $this->get($link)->assertRedirect();
        $this->assertSame(0, ImpersonationToken::count());

        $this->post($this->tenantUrl($this->tenant, '/impersonation/stop'));
        $this->get($link)->assertForbidden();
    }

    public function test_links_expire(): void
    {
        $link = $this->startImpersonation($this->superAdmin(), $this->member);

        $this->travel(61)->seconds();

        $this->get($link)->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_stop_returns_to_the_central_admin(): void
    {
        $admin = $this->superAdmin();
        $link = $this->startImpersonation($admin, $this->member);
        $this->get($link);

        $this->post($this->tenantUrl($this->tenant, '/impersonation/stop'))
            ->assertRedirect($this->centralUrl('/admin/tenants/acme/users'));

        $this->assertGuest('web');
        $this->assertAuthenticatedAs($admin, 'central');
        $this->get($this->tenantUrl($this->tenant, '/dashboard'))->assertRedirect($this->tenantUrl($this->tenant, '/login'));

        $log = ImpersonationLog::sole();
        $this->assertNotNull($log->ended_at);
        $this->assertSame('stopped', $log->end_reason);
    }

    public function test_cannot_change_impersonated_users_email_or_password(): void
    {
        $link = $this->startImpersonation($this->superAdmin(), $this->member);
        $this->get($link);

        $this->get($this->tenantUrl($this->tenant, '/profile'))
            ->assertOk()
            ->assertSee("email and password can't be changed", false);

        $this->put($this->tenantUrl($this->tenant, '/profile/email'), [
            'email' => 'stolen@evil.test', 'current_password' => 'password',
        ])->assertForbidden();
        $this->put($this->tenantUrl($this->tenant, '/profile/password'), [
            'current_password' => 'password', 'password' => 'hijacked1', 'password_confirmation' => 'hijacked1',
        ])->assertForbidden();

        $fresh = $this->tenant->run(fn () => $this->member->fresh());
        $this->assertSame($this->member->email, $fresh->email);
    }

    public function test_impersonated_tenant_admin_cannot_change_own_credentials_via_user_management(): void
    {
        $link = $this->startImpersonation($this->superAdmin(), $this->tenantAdmin);
        $this->get($link);

        $this->put($this->tenantUrl($this->tenant, "/users/{$this->tenantAdmin->id}"), [
            'name' => 'Tina', 'email' => 'other@evil.test',
        ])->assertForbidden();
    }

    public function test_cannot_start_a_second_impersonation_while_impersonating(): void
    {
        $admin = $this->superAdmin();
        $first = $this->startImpersonation($admin, $this->member);
        $this->get($first);

        $second = $this->startImpersonation($admin, $this->tenantAdmin);
        $this->get($second)->assertForbidden();

        $this->assertAuthenticatedAs($this->member, 'web');
    }

    public function test_suspended_tenants_cannot_be_impersonated(): void
    {
        $this->tenant->update(['status' => TenantStatus::Suspended]);
        $this->actingAs($this->superAdmin(), 'central');

        $this->post($this->centralUrl("/admin/tenants/acme/users/{$this->member->id}/impersonate"))->assertForbidden();
        $this->assertSame(0, ImpersonationToken::count());
    }

    public function test_unknown_user_returns_404(): void
    {
        $this->actingAs($this->superAdmin(), 'central');

        $this->post($this->centralUrl('/admin/tenants/acme/users/999/impersonate'))->assertNotFound();
    }

    public function test_logging_out_ends_the_impersonation(): void
    {
        $link = $this->startImpersonation($this->superAdmin(), $this->member);
        $this->get($link);

        $this->post($this->tenantUrl($this->tenant, '/logout'));

        $this->assertSame('logged out', ImpersonationLog::sole()->end_reason);
    }
}
