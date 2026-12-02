<?php

namespace App\Policies;

use App\Models\CentralAdmin;
use App\Models\User;

/**
 * Who can read the impersonation audit log.
 */
class ImpersonationLogPolicy
{
    /**
     * The whole platform's log: every central team member.
     */
    public function viewAny(CentralAdmin $admin): bool
    {
        return true;
    }

    /**
     * Inside a tenant: tenant admins see impersonations into their tenant.
     */
    public function viewTenantLog(User $user): bool
    {
        return $user->isAdmin();
    }
}
