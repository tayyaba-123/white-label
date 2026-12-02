<?php

namespace App\Policies;

use App\Enums\TenantRole;
use App\Models\User;
use App\Services\Impersonation;

/**
 * Tenant user management. Tenant admins manage the users of their own
 * tenant (the policy only ever sees users from the current tenant database).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    /**
     * Changing someone's email or password. Never allowed for the user that
     * is currently being impersonated.
     */
    public function updateCredentials(User $user, User $target): bool
    {
        if ($this->impersonation()->active() && $user->is($target)) {
            return false;
        }

        return $user->is($target) || $user->isAdmin();
    }

    public function changeRole(User $user, User $target): bool
    {
        return $user->isAdmin() && ! $user->is($target);
    }

    public function delete(User $user, User $target): bool
    {
        if (! $user->isAdmin() || $user->is($target)) {
            return false;
        }

        return ! $target->isAdmin() || User::where('role', TenantRole::Admin)->count() > 1;
    }

    /**
     * Tenant admins may log in as users of their own tenant, but never as
     * someone with equal or higher privileges, never as themselves and never
     * while already impersonating.
     */
    public function impersonate(User $user, User $target): bool
    {
        return $user->isAdmin()
            && ! $user->is($target)
            && ! $this->impersonation()->active()
            && $target->role->rank() < $user->role->rank();
    }

    protected function impersonation(): Impersonation
    {
        return app(Impersonation::class);
    }
}
