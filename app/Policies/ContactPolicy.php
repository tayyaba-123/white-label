<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

/**
 * Tenant admins see and manage every contact. Tenant users work with their
 * own contacts and with contacts shared with the team; only the owner (or
 * an admin) may delete a contact or change whether it is shared.
 */
class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->isAdmin() || $contact->isOwnedBy($user) || $contact->is_shared;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Contact $contact): bool
    {
        return $this->view($user, $contact);
    }

    public function share(User $user, Contact $contact): bool
    {
        return $user->isAdmin() || $contact->isOwnedBy($user);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->isAdmin() || $contact->isOwnedBy($user);
    }
}
