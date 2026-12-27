<?php

use App\Actions\Access\ChangeUserRoles;
use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

function changeRoles(User $actor, User $subject, string ...$roles): void
{
    app(ChangeUserRoles::class)->handle($actor, $subject, Role::query()->whereIn('name', $roles)->get());
}

it('replaces a person\'s roles', function () {
    $user = User::factory()->volunteer()->create();

    changeRoles(User::factory()->admin()->create(), $user, Role::FIXER);

    expect($user->fresh()->getRoleNames()->all())->toBe([Role::FIXER]);
});

it('stops a user manager making themselves an admin', function () {
    $manager = User::factory()->withPermissions(Permission::ManageUsers)->create();
    $before = $manager->getRoleNames()->all();

    expect(fn () => changeRoles($manager, $manager, Role::ADMIN, ...$before))
        ->toThrow(AuthorizationException::class)
        ->and($manager->fresh()->getRoleNames()->all())->toBe($before);
});

it('stops a user manager removing a role that outranks them', function () {
    User::factory()->admin()->create();
    $admin = User::factory()->admin()->create();
    $manager = User::factory()->withPermissions(Permission::ManageUsers)->create();

    expect(fn () => changeRoles($manager, $admin))
        ->toThrow(AuthorizationException::class)
        ->and($admin->fresh()->hasRole(Role::ADMIN))->toBeTrue();
});

it('leaves roles the actor could not grant alone when they do not change', function () {
    $permissions = Role::findByName(Role::FIXER)->permissions->pluck('name')->map(Permission::from(...));
    $manager = User::factory()->withPermissions(Permission::ManageUsers, ...$permissions)->create();
    $user = User::factory()->volunteer()->create();

    changeRoles($manager, $user, Role::VOLUNTEER, Role::FIXER);

    expect($user->fresh()->hasAllRoles([Role::VOLUNTEER, Role::FIXER]))->toBeTrue();
});

it('refuses to remove the last admin', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => changeRoles($admin, $admin, Role::FIXER))
        ->toThrow(ValidationException::class)
        ->and($admin->fresh()->hasRole(Role::ADMIN))->toBeTrue();
});

it('lets an admin step down when another admin remains', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    changeRoles($admin, $admin);

    expect($admin->fresh()->hasRole(Role::ADMIN))->toBeFalse();
});
