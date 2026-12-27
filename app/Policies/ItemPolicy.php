<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Item;
use App\Models\User;

class ItemPolicy
{
    /**
     * Seeing everyone's items. Listing your own needs no permission.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewAnyItem);
    }

    public function view(User $user, Item $item): bool
    {
        return $item->isOwnedBy($user) || $user->can(Permission::ViewAnyItem);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Item $item): bool
    {
        return $item->isOwnedBy($user) || $user->can(Permission::ManageItems);
    }

    /**
     * Owners may remove an item until it has been to an event. After that it
     * is part of the repair history.
     */
    public function delete(User $user, Item $item): bool
    {
        return $user->can(Permission::ManageItems)
            || ($item->isOwnedBy($user) && ! $item->hasBeenCheckedIn());
    }

    public function restore(User $user, Item $item): bool
    {
        return $user->can(Permission::RestoreRecords);
    }

    public function addNote(User $user, Item $item): bool
    {
        return $item->isOwnedBy($user) || $user->can(Permission::AddItemNotes);
    }

    public function updateStatus(User $user, Item $item): bool
    {
        return $user->can(Permission::UpdateItemStatus);
    }
}
