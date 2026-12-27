<?php

use App\Actions\Access\SaveRole;
use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

it('creates a role with the chosen permissions', function () {
    $role = app(SaveRole::class)->handle(
        User::factory()->admin()->create(),
        new Role,
        ['name' => 'Treasurer', 'is_open_to_applications' => true],
        [Permission::ViewReports],
    );

    expect($role->fresh())
        ->name->toBe('Treasurer')
        ->is_system->toBeFalse()
        ->is_open_to_applications->toBeTrue()
        ->permissionNames()->toBe(['reports.view']);
});

it('takes effect for people who already have the role', function () {
    $fixer = User::factory()->fixer()->create();

    app(SaveRole::class)->handle(
        User::factory()->admin()->create(),
        Role::findByName(Role::FIXER),
        ['name' => 'Repairer'],
        [Permission::FixAtEvents, Permission::ViewReports],
    );

    $fixer = $fixer->fresh();
    expect($fixer->can(Permission::ViewReports))->toBeTrue()
        ->and($fixer->can(Permission::ViewAnyItem))->toBeFalse();
});

it('refuses permissions the person does not hold', function () {
    $manager = User::factory()->withPermissions(Permission::ManageRoles)->create();

    expect(fn () => app(SaveRole::class)->handle($manager, new Role, ['name' => 'Sneaky'], [Permission::ManageUsers]))
        ->toThrow(AuthorizationException::class);
    $this->assertDatabaseMissing('roles', ['name' => 'Sneaky']);
});

it('refuses changes to the admin role, even by an admin', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => app(SaveRole::class)->handle($admin, Role::findByName(Role::ADMIN), ['name' => 'Boss'], []))
        ->toThrow(AuthorizationException::class)
        ->and($admin->can('delete', Role::findByName(Role::ADMIN)))->toBeFalse();
});

it('refuses changes to a role that outranks the person', function () {
    $manager = User::factory()->withPermissions(Permission::ManageRoles)->create();

    expect(fn () => app(SaveRole::class)->handle($manager, Role::findByName(Role::FIXER), ['name' => 'Fixer'], []))
        ->toThrow(AuthorizationException::class)
        ->and(Role::findByName(Role::FIXER)->permissions)->not->toBeEmpty();
});
