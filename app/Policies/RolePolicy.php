<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageRoles);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageRoles);
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can(Permission::ManageRoles)
            && ! $role->is_system
            && $user->holdsAll($role->permissionNames());
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->update($user, $role);
    }

    /**
     * Whether this person may give the role to someone, or take it away.
     */
    public function assign(User $user, Role $role): bool
    {
        return $user->holdsAll($role->permissionNames());
    }
}
