<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /**
     * Events are public, including to people who are not signed in.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Event $event): bool
    {
        return true;
    }

    /**
     * Seeing who is coming to fix and help. Everyone else sees numbers only.
     */
    public function viewTeam(User $user, Event $event): bool
    {
        return $user->canAny([Permission::FixAtEvents, Permission::HelpAtEvents, Permission::ManageEvents]);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageEvents);
    }

    public function update(User $user, Event $event): bool
    {
        return $user->can(Permission::ManageEvents);
    }

    /**
     * Once items have been checked in, the event is part of the repair history.
     */
    public function delete(User $user, Event $event): bool
    {
        return $user->can(Permission::ManageEvents) && ! $event->hasCheckedInItems();
    }

    public function restore(User $user, Event $event): bool
    {
        return $user->can(Permission::RestoreRecords);
    }

    public function checkIn(User $user, Event $event): bool
    {
        return $user->can(Permission::CheckInItems);
    }

    public function printCards(User $user, Event $event): bool
    {
        return $user->can(Permission::PrintItemCards);
    }

    public function email(User $user, Event $event): bool
    {
        return $user->can(Permission::EmailAttendees);
    }
}
