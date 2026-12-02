<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Throwable;

/**
 * Reads numbers out of a tenant's own database for central overviews.
 */
class TenantStats
{
    public function userCount(Tenant $tenant): ?int
    {
        try {
            return $tenant->run(fn () => User::count());
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  iterable<Tenant>  $tenants
     * @return array<string, int|null>
     */
    public function userCounts(iterable $tenants): array
    {
        $counts = [];

        foreach ($tenants as $tenant) {
            $counts[$tenant->getTenantKey()] = $this->userCount($tenant);
        }

        return $counts;
    }
}
