<?php

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;

// Written out in full on purpose: this is the agreed access table, so a change
// to a default role has to be made here as well.
test('default roles hold exactly the agreed permissions', function (?string $role, array $expected) {
    $user = $role ? User::factory()->withRole($role)->create() : User::factory()->create();

    $held = $user->getAllPermissions()->pluck('name')->sort()->values()->all();

    expect($held)->toBe(collect($expected)->sort()->values()->all());
})->with([
    'guest' => [null, []],
    'fixer' => [Role::FIXER, [
        'items.view-any', 'items.add-notes', 'items.update-status', 'events.fix',
    ]],
    'volunteer' => [Role::VOLUNTEER, [
        'items.view-any', 'items.add-notes', 'items.update-status',
        'events.help', 'events.check-in', 'events.print-cards',
    ]],
    'admin' => [Role::ADMIN, [
        'items.view-any', 'items.add-notes', 'items.update-status', 'items.manage',
        'events.fix', 'events.help', 'events.check-in', 'events.print-cards', 'events.manage', 'events.email',
        'reference.manage', 'users.manage', 'applications.review', 'roles.manage',
        'reports.view', 'records.restore',
    ]],
]);

test('every permission in the code is covered by the admin role', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->holdsAll(Permission::cases()))->toBeTrue();
});
