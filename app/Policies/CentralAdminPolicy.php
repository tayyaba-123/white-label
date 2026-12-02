<?php

namespace App\Policies;

use App\Enums\CentralRole;
use App\Models\CentralAdmin;

/**
 * Only super admins manage the central team.
 */
class CentralAdminPolicy
{
    public function viewAny(CentralAdmin $admin): bool
    {
        return $admin->isSuperAdmin();
    }

    public function create(CentralAdmin $admin): bool
    {
        return $admin->isSuperAdmin();
    }

    public function update(CentralAdmin $admin, CentralAdmin $member): bool
    {
        return $admin->isSuperAdmin();
    }

    /**
     * Changing roles: never your own (prevents locking yourself out).
     */
    public function changeRole(CentralAdmin $admin, CentralAdmin $member): bool
    {
        return $admin->isSuperAdmin() && ! $admin->is($member);
    }

    public function delete(CentralAdmin $admin, CentralAdmin $member): bool
    {
        if (! $admin->isSuperAdmin() || $admin->is($member)) {
            return false;
        }

        // Never remove the last super admin.
        return ! $member->isSuperAdmin()
            || CentralAdmin::where('role', CentralRole::SuperAdmin)->count() > 1;
    }
}
