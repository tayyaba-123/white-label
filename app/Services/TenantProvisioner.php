<?php

namespace App\Services;

use App\Enums\TenantRole;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Creates and removes tenants (central record, domains, tenant database,
 * first tenant admin).
 */
class TenantProvisioner
{
    public function __construct(protected BrandingManager $branding) {}

    /**
     * @param  array{id: string, name: string}  $details
     * @param  list<string>  $domains
     * @param  array{name: string, email: string, password: string}  $admin
     */
    public function create(array $details, array $domains, string $primaryDomain, array $admin): Tenant
    {
        // Creating the tenant also creates and migrates its database (see TenancyServiceProvider).
        /** @var Tenant $tenant */
        $tenant = Tenant::create([
            'id' => $details['id'],
            'name' => $details['name'],
            'status' => TenantStatus::Active,
        ]);

        try {
            foreach (array_unique($domains) as $domain) {
                $tenant->domains()->create([
                    'domain' => $domain,
                    'is_primary' => $domain === $primaryDomain,
                ]);
            }

            $tenant->run(fn () => User::create([
                'name' => $admin['name'],
                'email' => $admin['email'],
                'password' => $admin['password'],
                'role' => TenantRole::Admin,
            ]));
        } catch (Throwable $e) {
            $this->delete($tenant);

            throw $e;
        }

        return $tenant->fresh('domains');
    }

    public function delete(Tenant $tenant): void
    {
        $storage = base_path('storage/'.config('tenancy.filesystem.suffix_base').$tenant->getTenantKey());

        // Deleting the tenant drops its database (see TenancyServiceProvider).
        $tenant->delete();

        File::deleteDirectory($storage);
        $this->branding->deleteAll($tenant);
    }
}
