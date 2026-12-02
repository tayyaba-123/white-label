<?php

namespace App\Policies;

use App\Models\CentralAdmin;
use App\Models\Tenant;

/**
 * Central team permissions on tenants.
 *
 *  - super admin: full access
 *  - support: can view and impersonate, but can't create, edit or delete
 */
class TenantPolicy
{
    public function viewAny(CentralAdmin $admin): bool
    {
        return true;
    }

    public function view(CentralAdmin $admin, Tenant $tenant): bool
    {
        return true;
    }

    public function create(CentralAdmin $admin): bool
    {
        return $admin->isSuperAdmin();
    }

    public function update(CentralAdmin $admin, Tenant $tenant): bool
    {
        return $admin->isSuperAdmin();
    }

    public function suspend(CentralAdmin $admin, Tenant $tenant): bool
    {
        return $admin->isSuperAdmin() && ! $tenant->isSuspended();
    }

    public function reactivate(CentralAdmin $admin, Tenant $tenant): bool
    {
        return $admin->isSuperAdmin() && $tenant->isSuspended();
    }

    public function delete(CentralAdmin $admin, Tenant $tenant): bool
    {
        return $admin->isSuperAdmin();
    }

    public function manageDomains(CentralAdmin $admin, Tenant $tenant): bool
    {
        return $admin->isSuperAdmin();
    }

    /**
     * Both central roles may "log in as" any user of an active tenant. Central
     * admins rank above every tenant role, so this never escalates privileges.
     */
    public function impersonate(CentralAdmin $admin, Tenant $tenant): bool
    {
        return ! $tenant->isSuspended();
    }
}
