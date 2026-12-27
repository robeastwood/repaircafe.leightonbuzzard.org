<?php

use App\Enums\Permission;
use App\Models\Category;
use App\Models\Event;
use App\Models\RoleApplication;
use App\Models\Skill;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Facades\Gate;

test('each ability is granted by its own permission and no other', function (Permission $permission, string $ability, Closure $subject) {
    $target = $subject();
    $allowed = User::factory()->withPermissions($permission)->create();
    $everythingElse = User::factory()->withPermissions(
        ...array_filter(Permission::cases(), fn (Permission $case) => $case !== $permission),
    )->create();

    expect($allowed->can($ability, $target))->toBeTrue()
        ->and($everythingElse->can($ability, $target))->toBeFalse();
})->with([
    'create events' => [Permission::ManageEvents, 'create', fn () => Event::class],
    'update events' => [Permission::ManageEvents, 'update', fn () => Event::factory()->create()],
    'delete events' => [Permission::ManageEvents, 'delete', fn () => Event::factory()->create()],
    'restore events' => [Permission::RestoreRecords, 'restore', fn () => Event::factory()->create()],
    'check in items' => [Permission::CheckInItems, 'checkIn', fn () => Event::factory()->create()],
    'print item cards' => [Permission::PrintItemCards, 'printCards', fn () => Event::factory()->create()],
    'email attendees' => [Permission::EmailAttendees, 'email', fn () => Event::factory()->create()],
    'update venues' => [Permission::ManageReferenceData, 'update', fn () => Venue::factory()->create()],
    'update categories' => [Permission::ManageReferenceData, 'update', fn () => Category::factory()->create()],
    'update skills' => [Permission::ManageReferenceData, 'update', fn () => Skill::factory()->create()],
    'restore venues' => [Permission::RestoreRecords, 'restore', fn () => Venue::factory()->create()],
    'list users' => [Permission::ManageUsers, 'viewAny', fn () => User::class],
    'update users' => [Permission::ManageUsers, 'update', fn () => User::factory()->create()],
    'review applications' => [Permission::ReviewApplications, 'review', fn () => RoleApplication::factory()->create()],
]);

test('a user manager cannot edit or delete someone with more access than they have', function (string $ability) {
    $manager = User::factory()->withPermissions(Permission::ManageUsers)->create();
    User::factory()->admin()->create();
    $admin = User::factory()->admin()->create();

    expect($manager->can($ability, $admin))->toBeFalse();
})->with(['update', 'delete']);

test('the last admin cannot be deleted', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->can('delete', $admin))->toBeFalse();

    $second = User::factory()->admin()->create();

    expect($second->can('delete', $admin))->toBeTrue();
});

test('events can be viewed without signing in', function () {
    expect(Gate::forUser(null)->allows('view', Event::factory()->create()))->toBeTrue();
});
