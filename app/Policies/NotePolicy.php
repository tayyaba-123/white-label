<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\Note;
use App\Models\User;

class NotePolicy
{
    public function create(User $user, Contact $contact): bool
    {
        return $user->can('view', $contact);
    }

    public function delete(User $user, Note $note): bool
    {
        return $user->isAdmin() || $note->user_id === $user->id;
    }
}
