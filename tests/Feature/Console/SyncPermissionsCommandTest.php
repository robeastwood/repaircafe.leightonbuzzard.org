<?php

use App\Enums\Permission;
use App\Models\Role;
use Spatie\Permission\Models\Permission as PermissionModel;

it('keeps the changes admins have made to roles', function () {
    $fixer = Role::findByName(Role::FIXER);
    $fixer->update(['name' => 'Repairer']);
    $fixer->syncPermissions(Permission::FixAtEvents);
    Role::findByName(Role::VOLUNTEER)->delete();

    $this->artisan('permissions:sync')->assertSuccessful();

    expect(Role::query()->orderBy('name')->pluck('name')->all())->toBe(['Admin', 'Repairer'])
        ->and($fixer->fresh()->permissionNames())->toBe(['events.fix']);
});

it('adds new permissions to the admin role and removes obsolete ones', function () {
    PermissionModel::findByName(Permission::ViewReports->value)->delete();
    PermissionModel::create(['name' => 'old.permission']);

    $this->artisan('permissions:sync')->assertSuccessful();

    $this->assertDatabaseMissing('permissions', ['name' => 'old.permission']);
    expect(Role::findByName(Role::ADMIN)->permissionNames())->toContain('reports.view');
});
