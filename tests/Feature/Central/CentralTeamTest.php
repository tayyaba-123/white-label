<?php

namespace Tests\Feature\Central;

use App\Enums\CentralRole;
use App\Models\CentralAdmin;
use Tests\TestCase;

class CentralTeamTest extends TestCase
{
    public function test_super_admin_manages_the_central_team(): void
    {
        $this->actingAs($this->superAdmin(), 'central');

        $this->get($this->centralUrl('/admin/admins'))->assertOk();

        $this->post($this->centralUrl('/admin/admins'), [
            'name' => 'Sam Support',
            'email' => 'sam@platform.test',
            'role' => 'support',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect($this->centralUrl('/admin/admins'));

        $sam = CentralAdmin::where('email', 'sam@platform.test')->firstOrFail();
        $this->assertSame(CentralRole::Support, $sam->role);

        $this->put($this->centralUrl("/admin/admins/{$sam->id}"), [
            'name' => 'Sam', 'email' => 'sam@platform.test', 'role' => 'super_admin',
        ])->assertRedirect();
        $this->assertSame(CentralRole::SuperAdmin, $sam->fresh()->role);

        $this->delete($this->centralUrl("/admin/admins/{$sam->id}"))->assertRedirect();
        $this->assertNull($sam->fresh());
    }

    public function test_support_cannot_manage_the_central_team(): void
    {
        $other = $this->supportAdmin();
        $this->actingAs($this->supportAdmin(), 'central');

        $this->get($this->centralUrl('/admin/admins'))->assertForbidden();
        $this->post($this->centralUrl('/admin/admins'), [])->assertForbidden();
        $this->delete($this->centralUrl("/admin/admins/{$other->id}"))->assertForbidden();
    }

    public function test_super_admin_cannot_delete_or_demote_themselves(): void
    {
        $me = $this->superAdmin();
        $this->actingAs($me, 'central');

        $this->delete($this->centralUrl("/admin/admins/{$me->id}"))->assertForbidden();

        $this->put($this->centralUrl("/admin/admins/{$me->id}"), [
            'name' => $me->name, 'email' => $me->email, 'role' => 'support',
        ]);
        $this->assertSame(CentralRole::SuperAdmin, $me->fresh()->role);
    }
}
