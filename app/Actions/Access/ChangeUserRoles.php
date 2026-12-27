<?php

namespace App\Actions\Access;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChangeUserRoles
{
    /**
     * Set a person's roles, checking each role that is added or removed.
     *
     * @param  Collection<int, Role>  $roles
     */
    public function handle(User $actor, User $subject, Collection $roles): void
    {
        DB::transaction(function () use ($actor, $subject, $roles) {
            // Serialise changes to who is an admin, so two admins cannot
            // remove each other at the same moment and leave nobody.
            Role::query()->where('is_system', true)->lockForUpdate()->get();

            $current = Role::query()->with('permissions')->whereKey($subject->roles()->pluck('roles.id'))->get();
            $roles->loadMissing('permissions');

            $changed = $roles->diff($current)->merge($current->diff($roles));

            foreach ($changed as $role) {
                Gate::forUser($actor)->authorize('assign', $role);
            }

            $losesAdmin = $current->diff($roles)->contains('is_system', true);

            if ($losesAdmin && $subject->isLastAdmin()) {
                throw ValidationException::withMessages([
                    'roles' => __('There must always be at least one admin.'),
                ]);
            }

            $subject->syncRoles($roles);
        });
    }
}
