<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

/**
 * Everyone can use and create tags; only tenant admins rename or delete them
 * (tags are shared by the whole tenant).
 */
class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Tag $tag): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $user->isAdmin();
    }
}
