<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Note;
use App\Models\User;

class NotePolicy
{
    /**
     * Notes are a record of the repair, so not even their authors may change
     * them. Organisers can, for example when someone asks to be taken out.
     */
    public function update(User $user, Note $note): bool
    {
        return $user->can(Permission::ManageItems);
    }

    public function delete(User $user, Note $note): bool
    {
        return $user->can(Permission::ManageItems);
    }
}
