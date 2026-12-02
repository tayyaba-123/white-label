<?php

namespace Tests\Feature\Isolation;

use App\Enums\TenantRole;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataIsolationTest extends TestCase
{
    protected Tenant $acme;

    protected Tenant $globex;

    protected User $acmeAdmin;

    protected User $globexAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->acme = $this->createTenant('acme');
        $this->globex = $this->createTenant('globex');
        $this->acmeAdmin = $this->createTenantUser($this->acme, TenantRole::Admin, ['email' => 'admin@acme.test']);
        $this->globexAdmin = $this->createTenantUser($this->globex, TenantRole::Admin, ['email' => 'admin@globex.test']);
    }

    public function test_each_tenant_has_its_own_database_file(): void
    {
        $acmeDb = $this->acme->run(fn () => DB::connection()->getDatabaseName());
        $globexDb = $this->globex->run(fn () => DB::connection()->getDatabaseName());

        $this->assertStringEndsWith('testing_tenant_acme.sqlite', $acmeDb);
        $this->assertStringEndsWith('testing_tenant_globex.sqlite', $globexDb);
        $this->assertFileExists($acmeDb);
        $this->assertFileExists($globexDb);

        // Tenant tables never exist in the central database.
        $this->assertFalse(DB::connection('central')->getSchemaBuilder()->hasTable('contacts'));
    }

    public function test_tenant_rows_are_invisible_to_other_tenants(): void
    {
        $this->acme->run(function () {
            Contact::factory()->count(3)->create(['user_id' => $this->acmeAdmin->id]);
            Tag::create(['name' => 'acme-only']);
        });

        $this->assertSame(3, $this->acme->run(fn () => Contact::count()));
        $this->assertSame(0, $this->globex->run(fn () => Contact::count()));
        $this->assertSame(0, $this->globex->run(fn () => Tag::count()));
        $this->assertSame(1, $this->globex->run(fn () => User::count()));
    }

    public function test_http_requests_only_see_the_current_tenants_data(): void
    {
        $this->acme->run(fn () => Contact::factory()->create(['user_id' => $this->acmeAdmin->id, 'name' => 'Acme Customer']));
        $globexContact = $this->globex->run(function () {
            Contact::factory()->create(['user_id' => $this->globexAdmin->id, 'name' => 'Globex Customer One']);

            return Contact::factory()->create(['user_id' => $this->globexAdmin->id, 'name' => 'Globex Customer Two'])->id;
        });

        $this->loginTenantUser($this->acme, $this->acmeAdmin);

        $this->get($this->tenantUrl($this->acme, '/contacts'))
            ->assertOk()
            ->assertSee('Acme Customer')
            ->assertDontSee('Globex Customer');

        // Same numeric id space, different databases: Globex's contact #2 doesn't exist in Acme.
        $this->get($this->tenantUrl($this->acme, "/contacts/{$globexContact}"))->assertNotFound();

        $this->get($this->tenantUrl($this->acme, '/users'))
            ->assertSee('admin@acme.test')
            ->assertDontSee('admin@globex.test');
    }

    public function test_same_email_can_exist_in_two_tenants_independently(): void
    {
        $acmeUser = $this->createTenantUser($this->acme, TenantRole::User, ['email' => 'shared@example.test']);
        $globexUser = $this->createTenantUser($this->globex, TenantRole::User, ['email' => 'shared@example.test', 'password' => 'globex-secret']);

        // Acme's password does not unlock Globex's account with the same email.
        $this->post($this->tenantUrl($this->globex, '/login'), ['email' => 'shared@example.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->loginTenantUser($this->acme, $acmeUser);
        $this->assertAuthenticatedAs($acmeUser, 'web');
        $this->assertSame($acmeUser->id, $globexUser->id);
    }
}
