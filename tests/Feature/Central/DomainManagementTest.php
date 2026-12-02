<?php

namespace Tests\Feature\Central;

use App\Models\Domain;
use Tests\TestCase;

class DomainManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->superAdmin(), 'central');
    }

    public function test_can_add_a_custom_domain(): void
    {
        $tenant = $this->createTenant('acme');

        $this->post($this->centralUrl('/admin/tenants/acme/domains'), ['domain' => 'HTTPS://App.Acme.Test/'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($tenant->domains()->where('domain', 'app.acme.test')->exists());
        $this->get('http://app.acme.test/login')->assertOk();
    }

    public function test_domain_format_is_validated(): void
    {
        $this->createTenant('acme');

        foreach (['not a domain', 'nodot', '-bad-.test', 'a..b.test', str_repeat('a', 64).'.test'] as $domain) {
            $this->post($this->centralUrl('/admin/tenants/acme/domains'), ['domain' => $domain])
                ->assertSessionHasErrors('domain');
        }
    }

    public function test_domains_must_be_unique_and_not_central(): void
    {
        $this->createTenant('acme');
        $this->createTenant('globex', [], ['app.globex.test']);

        $this->post($this->centralUrl('/admin/tenants/acme/domains'), ['domain' => 'app.globex.test'])
            ->assertSessionHasErrors('domain');
        $this->post($this->centralUrl('/admin/tenants/acme/domains'), ['domain' => 'acme.platform.test'])
            ->assertSessionHasErrors('domain');
        $this->post($this->centralUrl('/admin/tenants/acme/domains'), ['domain' => 'platform.test'])
            ->assertSessionHasErrors('domain');
    }

    public function test_marking_a_domain_primary_unmarks_the_others(): void
    {
        $tenant = $this->createTenant('acme', [], ['app.acme.test']);
        $custom = Domain::where('domain', 'app.acme.test')->first();

        $this->patch($this->centralUrl("/admin/tenants/acme/domains/{$custom->id}/primary"))->assertRedirect();

        $this->assertSame(['app.acme.test'], $tenant->domains()->where('is_primary', true)->pluck('domain')->all());
    }

    public function test_cannot_remove_the_last_domain(): void
    {
        $tenant = $this->createTenant('acme');
        $only = $tenant->domains->first();

        $this->delete($this->centralUrl("/admin/tenants/acme/domains/{$only->id}"))->assertSessionHas('error');

        $this->assertSame(1, $tenant->domains()->count());
    }

    public function test_cannot_remove_the_primary_domain_but_can_remove_others(): void
    {
        $tenant = $this->createTenant('acme', [], ['app.acme.test']);
        $primary = $tenant->primaryDomain();
        $custom = Domain::where('domain', 'app.acme.test')->first();

        $this->delete($this->centralUrl("/admin/tenants/acme/domains/{$primary->id}"))->assertSessionHas('error');
        $this->delete($this->centralUrl("/admin/tenants/acme/domains/{$custom->id}"))->assertSessionHas('status');

        $this->assertSame(['acme.platform.test'], $tenant->domains()->pluck('domain')->all());
        $this->get('http://app.acme.test/login')->assertNotFound();
    }

    public function test_domains_of_another_tenant_cannot_be_touched(): void
    {
        $this->createTenant('acme');
        $globex = $this->createTenant('globex', [], ['app.globex.test']);
        $foreign = Domain::where('domain', 'app.globex.test')->first();

        $this->delete($this->centralUrl("/admin/tenants/acme/domains/{$foreign->id}"))->assertNotFound();
        $this->assertSame(2, $globex->domains()->count());
    }
}
