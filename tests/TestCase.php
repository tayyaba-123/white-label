<?php

namespace Tests;

use App\Enums\TenantRole;
use App\Models\CentralAdmin;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->cleanTenantArtifacts();

        // Branding files live on the central public disk; never touch the real one.
        Storage::fake('public');

        // Keep tenant storage folders of the test suite away from local dev data.
        config(['tenancy.filesystem.suffix_base' => 'testing_tenant_']);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->cleanTenantArtifacts();

        parent::tearDown();
    }

    protected function cleanTenantArtifacts(): void
    {
        foreach (File::glob(database_path('testing_tenant_*')) as $file) {
            File::delete($file);
        }

        foreach (File::glob(base_path('storage/testing_tenant_*')) as $dir) {
            File::deleteDirectory($dir);
        }
    }

    /**
     * Create a tenant (database + migrations) with a primary subdomain.
     */
    protected function createTenant(string $id, array $attributes = [], array $extraDomains = []): Tenant
    {
        /** @var Tenant $tenant */
        $tenant = Tenant::create(array_merge([
            'id' => $id,
            'name' => ucfirst($id),
            'status' => 'active',
        ], $attributes));

        $tenant->domains()->create(['domain' => "{$id}.platform.test", 'is_primary' => true]);

        foreach ($extraDomains as $domain) {
            $tenant->domains()->create(['domain' => $domain, 'is_primary' => false]);
        }

        return $tenant->fresh('domains');
    }

    protected function createTenantUser(Tenant $tenant, TenantRole $role = TenantRole::User, array $attributes = []): User
    {
        return $tenant->run(fn () => User::factory()->create(array_merge(['role' => $role], $attributes)));
    }

    protected function superAdmin(array $attributes = []): CentralAdmin
    {
        return CentralAdmin::factory()->superAdmin()->create($attributes);
    }

    protected function supportAdmin(array $attributes = []): CentralAdmin
    {
        return CentralAdmin::factory()->support()->create($attributes);
    }

    protected function tenantUrl(Tenant|string $tenant, string $path = '/'): string
    {
        $id = $tenant instanceof Tenant ? $tenant->id : $tenant;

        return "http://{$id}.platform.test".$path;
    }

    protected function centralUrl(string $path = '/admin'): string
    {
        return 'http://platform.test'.$path;
    }

    /**
     * Log a tenant user in through the real login form (sets the session marker).
     */
    protected function loginTenantUser(Tenant $tenant, User $user, string $password = 'password'): void
    {
        $this->post($this->tenantUrl($tenant, '/login'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect($this->tenantUrl($tenant, '/dashboard'));
    }

    protected function loginCentral(CentralAdmin $admin, string $password = 'password'): void
    {
        $this->post($this->centralUrl('/admin/login'), [
            'email' => $admin->email,
            'password' => $password,
        ])->assertRedirect($this->centralUrl('/admin'));
    }
}
