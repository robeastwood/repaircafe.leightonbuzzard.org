<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\RoleApplication;
use App\Models\User;

class RoleApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ReviewApplications);
    }

    public function review(User $user, RoleApplication $application): bool
    {
        return $user->can(Permission::ReviewApplications);
    }
}
