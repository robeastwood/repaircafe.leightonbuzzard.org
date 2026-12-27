<?php

namespace App\Actions\Access;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Bring the permissions table in line with the Permission enum. Runs on every
 * deploy, so it must never undo changes admins have made to their roles.
 */
class SyncPermissions
{
    public function __construct(private PermissionRegistrar $registrar) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $isFirstInstall = Role::query()->doesntExist();

            foreach (Permission::cases() as $permission) {
                PermissionModel::findOrCreate($permission->value);
            }

            PermissionModel::query()
                ->whereNotIn('name', array_column(Permission::cases(), 'value'))
                ->delete();

            $this->registrar->forgetCachedPermissions();

            if ($isFirstInstall) {
                $this->createDefaultRoles();
            }

            Role::query()
                ->where('is_system', true)
                ->each(fn (Role $role) => $role->syncPermissions(Permission::cases()));
        });

        $this->registrar->forgetCachedPermissions();
    }

    private function createDefaultRoles(): void
    {
        $admin = new Role(['name' => Role::ADMIN, 'description' => 'Full access, including people, roles and reports.']);
        $admin->is_system = true;
        $admin->save();

        $handlesItems = [Permission::ViewAnyItem, Permission::AddItemNotes, Permission::UpdateItemStatus];

        Role::query()->create([
            'name' => Role::FIXER,
            'description' => 'Repairs items at events and records the outcome.',
            'is_open_to_applications' => true,
        ])->syncPermissions([...$handlesItems, Permission::FixAtEvents]);

        Role::query()->create([
            'name' => Role::VOLUNTEER,
            'description' => 'Welcomes visitors, checks items in and helps run events.',
            'is_open_to_applications' => true,
        ])->syncPermissions([
            ...$handlesItems,
            Permission::HelpAtEvents,
            Permission::CheckInItems,
            Permission::PrintItemCards,
        ]);
    }
}
