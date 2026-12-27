<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageUsers);
    }

    public function view(User $user, User $subject): bool
    {
        return $user->can(Permission::ManageUsers);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageUsers);
    }

    /**
     * Changing someone's email address is enough to take over their account,
     * so nobody may edit a person who has access they lack themselves.
     */
    public function update(User $user, User $subject): bool
    {
        return $user->can(Permission::ManageUsers)
            && $user->holdsAll($subject->getAllPermissions()->pluck('name'));
    }

    /**
     * People delete their own account from their settings, with a password.
     */
    public function delete(User $user, User $subject): bool
    {
        return $this->update($user, $subject) && ! $subject->is($user) && ! $subject->isLastAdmin();
    }
}
