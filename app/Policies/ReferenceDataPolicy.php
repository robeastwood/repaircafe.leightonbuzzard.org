<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared rules for the lists admins maintain: venues, categories and skills.
 */
abstract class ReferenceDataPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageReferenceData);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageReferenceData);
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can(Permission::ManageReferenceData);
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can(Permission::ManageReferenceData);
    }

    public function restore(User $user, Model $record): bool
    {
        return $user->can(Permission::RestoreRecords);
    }
}
