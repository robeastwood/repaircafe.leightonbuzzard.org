<?php

namespace App\Actions\Access;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveRole
{
    /**
     * Create or update a role.
     *
     * @param  array{name: string, description?: string|null, is_open_to_applications?: bool}  $attributes
     * @param  list<Permission>  $permissions
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, Role $role, array $attributes, array $permissions): Role
    {
        $role->exists
            ? Gate::forUser($actor)->authorize('update', $role)
            : Gate::forUser($actor)->authorize('create', Role::class);

        if (! $actor->holdsAll($permissions)) {
            throw new AuthorizationException(__('You can only include permissions you have yourself.'));
        }

        return DB::transaction(function () use ($role, $attributes, $permissions) {
            $role->fill([
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'is_open_to_applications' => $attributes['is_open_to_applications'] ?? false,
            ])->save();

            return $role->syncPermissions($permissions);
        });
    }
}
