<?php

namespace Tests\Feature\Tenant;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    protected Tenant $tenant;

    protected User $admin;

    protected User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('acme');
        $this->admin = $this->createTenantUser($this->tenant, TenantRole::Admin, ['email' => 'admin@acme.test']);
        $this->member = $this->createTenantUser($this->tenant, TenantRole::User, ['email' => 'user@acme.test']);
    }

    protected function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    public function test_tenant_admin_manages_users(): void
    {
        $this->loginTenantUser($this->tenant, $this->admin);

        $this->get($this->url('/users'))->assertOk()->assertSee('user@acme.test');

        $this->post($this->url('/users'), [
            'name' => 'New Person',
            'email' => 'new@acme.test',
            'role' => 'user',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect($this->url('/users'));

        $created = $this->tenant->run(fn () => User::where('email', 'new@acme.test')->first());
        $this->assertSame(TenantRole::User, $created->role);

        $this->put($this->url("/users/{$created->id}"), [
            'name' => 'Renamed', 'email' => 'new@acme.test', 'role' => 'admin',
        ])->assertRedirect();
        $this->assertSame(TenantRole::Admin, $this->tenant->run(fn () => $created->fresh()->role));

        $this->delete($this->url("/users/{$created->id}"))->assertRedirect();
        $this->assertNull($this->tenant->run(fn () => User::find($created->id)));
    }

    public function test_email_must_be_unique_within_the_tenant(): void
    {
        $this->loginTenantUser($this->tenant, $this->admin);

        $this->post($this->url('/users'), [
            'name' => 'Dup', 'email' => 'user@acme.test', 'role' => 'user',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_tenant_user_cannot_manage_users(): void
    {
        $this->loginTenantUser($this->tenant, $this->member);

        $this->get($this->url('/users'))->assertForbidden();
        $this->get($this->url('/users/create'))->assertForbidden();
        $this->post($this->url('/users'), [])->assertForbidden();
        $this->get($this->url("/users/{$this->admin->id}/edit"))->assertForbidden();
        $this->delete($this->url("/users/{$this->admin->id}"))->assertForbidden();
        $this->get($this->url('/dashboard'))->assertOk()->assertDontSee($this->url('/users'));
    }

    public function test_admin_cannot_delete_or_demote_themselves(): void
    {
        $this->loginTenantUser($this->tenant, $this->admin);

        $this->delete($this->url("/users/{$this->admin->id}"))->assertForbidden();

        $this->put($this->url("/users/{$this->admin->id}"), [
            'name' => 'Me', 'email' => 'admin@acme.test', 'role' => 'user',
        ])->assertRedirect();
        $this->assertSame(TenantRole::Admin, $this->tenant->run(fn () => $this->admin->fresh()->role));
    }

    public function test_users_update_their_own_profile_and_password(): void
    {
        $this->loginTenantUser($this->tenant, $this->member);

        $this->put($this->url('/profile'), ['name' => 'Updated Name'])->assertRedirect();

        $this->put($this->url('/profile/password'), [
            'current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('current_password');

        $this->put($this->url('/profile/password'), [
            'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        $fresh = $this->tenant->run(fn () => $this->member->fresh());
        $this->assertSame('Updated Name', $fresh->name);
        $this->assertTrue(Hash::check('new-password', $fresh->password));
    }
}
