<?php

namespace Tests\Feature\Tenant;

use App\Enums\TenantRole;
use App\Models\ImpersonationLog;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class TenantImpersonationTest extends TestCase
{
    protected Tenant $tenant;

    protected User $admin;

    protected User $otherAdmin;

    protected User $member;

    protected User $otherMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('acme');
        $this->admin = $this->createTenantUser($this->tenant, TenantRole::Admin, ['name' => 'Ada Admin']);
        $this->otherAdmin = $this->createTenantUser($this->tenant, TenantRole::Admin, ['name' => 'Otto Admin']);
        $this->member = $this->createTenantUser($this->tenant, TenantRole::User, ['name' => 'Mia Member']);
        $this->otherMember = $this->createTenantUser($this->tenant, TenantRole::User, ['name' => 'Max Member']);
    }

    protected function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    public function test_tenant_admin_logs_in_as_one_of_their_users_and_stops(): void
    {
        $this->loginTenantUser($this->tenant, $this->admin);

        $this->get($this->url('/users'))->assertSee('Log in as');

        $this->post($this->url("/users/{$this->member->id}/impersonate"))->assertRedirect($this->url('/dashboard'));
        $this->assertAuthenticatedAs($this->member, 'web');

        $this->get($this->url('/dashboard'))
            ->assertOk()
            ->assertSee('You are impersonating')
            ->assertSee('Mia Member')
            ->assertSee('Stop impersonating');

        $this->post($this->url('/impersonation/stop'))->assertRedirect($this->url('/users'));
        $this->assertAuthenticatedAs($this->admin, 'web');
        $this->get($this->url('/dashboard'))->assertDontSee('You are impersonating');

        $log = ImpersonationLog::sole();
        $this->assertSame('tenant', $log->context);
        $this->assertSame('acme', $log->tenant_id);
        $this->assertSame('tenant_user', $log->impersonator_type);
        $this->assertSame($this->admin->id, $log->impersonator_id);
        $this->assertSame($this->member->id, $log->impersonated_user_id);
        $this->assertNotNull($log->started_at);
        $this->assertNotNull($log->ended_at);
    }

    public function test_cannot_impersonate_someone_with_equal_or_higher_privileges(): void
    {
        $this->loginTenantUser($this->tenant, $this->admin);

        $this->post($this->url("/users/{$this->otherAdmin->id}/impersonate"))->assertForbidden();
        $this->post($this->url("/users/{$this->admin->id}/impersonate"))->assertForbidden();

        $this->assertAuthenticatedAs($this->admin, 'web');
        $this->assertSame(0, ImpersonationLog::count());
    }

    public function test_tenant_users_cannot_impersonate(): void
    {
        $this->loginTenantUser($this->tenant, $this->member);

        $this->post($this->url("/users/{$this->otherMember->id}/impersonate"))->assertForbidden();
        $this->post($this->url("/users/{$this->admin->id}/impersonate"))->assertForbidden();
    }

    public function test_cannot_impersonate_while_already_impersonating(): void
    {
        // A central admin impersonates a tenant admin...
        $this->actingAs($this->superAdmin(), 'central');
        $link = $this->post($this->centralUrl("/admin/tenants/acme/users/{$this->admin->id}/impersonate"))->headers->get('Location');
        $this->get($link);
        $this->assertAuthenticatedAs($this->admin, 'web');

        // ...who then can't chain into another impersonation.
        $this->get($this->url('/users'))->assertOk()->assertDontSee('Log in as');
        $this->post($this->url("/users/{$this->member->id}/impersonate"))->assertForbidden();
        $this->assertAuthenticatedAs($this->admin, 'web');
    }

    public function test_cannot_change_email_or_password_of_impersonated_user(): void
    {
        $this->loginTenantUser($this->tenant, $this->admin);
        $this->post($this->url("/users/{$this->member->id}/impersonate"));

        $this->put($this->url('/profile/email'), ['email' => 'new@acme.test', 'current_password' => 'password'])->assertForbidden();
        $this->put($this->url('/profile/password'), [
            'current_password' => 'password', 'password' => 'changed123', 'password_confirmation' => 'changed123',
        ])->assertForbidden();

        $this->assertSame($this->member->email, $this->tenant->run(fn () => $this->member->fresh()->email));
    }

    public function test_tenant_admin_sees_the_tenant_audit_log_but_users_do_not(): void
    {
        $this->loginTenantUser($this->tenant, $this->admin);
        $this->post($this->url("/users/{$this->member->id}/impersonate"));
        $this->post($this->url('/impersonation/stop'));

        $this->get($this->url('/audit'))->assertOk()->assertSee(['Ada Admin', 'Mia Member', 'Within tenant']);

        $this->post($this->url('/logout'));
        $this->loginTenantUser($this->tenant, $this->member);
        $this->get($this->url('/audit'))->assertForbidden();
    }

    public function test_central_audit_log_lists_both_contexts_and_filters(): void
    {
        $globex = $this->createTenant('globex');
        ImpersonationLog::create([
            'context' => 'central', 'tenant_id' => 'globex', 'impersonator_type' => 'central_admin', 'impersonator_id' => 1,
            'impersonator_name' => 'Sam Support', 'impersonator_email' => 'sam@platform.test', 'impersonator_role' => 'support',
            'impersonated_user_id' => 1, 'impersonated_name' => 'Gary Globex', 'impersonated_email' => 'gary@globex.test',
            'started_at' => now(),
        ]);
        $this->loginTenantUser($this->tenant, $this->admin);
        $this->post($this->url("/users/{$this->member->id}/impersonate"));

        $this->actingAs($this->supportAdmin(), 'central');

        $this->get($this->centralUrl('/admin/impersonation-logs'))
            ->assertOk()
            ->assertSee(['Sam Support', 'Gary Globex', 'Ada Admin', 'Mia Member', 'Central → tenant', 'Within tenant']);

        $this->get($this->centralUrl('/admin/impersonation-logs?context=tenant'))
            ->assertSee('Mia Member')->assertDontSee('Gary Globex');
        $this->get($this->centralUrl('/admin/impersonation-logs?tenant=globex'))
            ->assertSee('Gary Globex')->assertDontSee('Mia Member');
        $this->get($this->centralUrl('/admin/tenants/acme/audit'))
            ->assertOk()->assertSee('Mia Member')->assertDontSee('Gary Globex');

        // A tenant admin only ever sees their own tenant's entries.
        $this->get($this->url('/audit'))->assertDontSee('Gary Globex');
    }
}
