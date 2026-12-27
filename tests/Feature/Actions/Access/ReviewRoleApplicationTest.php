<?php

use App\Actions\Access\ReviewRoleApplication;
use App\Enums\ApplicationStatus;
use App\Enums\Permission;
use App\Models\Role;
use App\Models\RoleApplication;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

it('grants the role when an application is approved', function () {
    $this->freezeSecond();
    $admin = User::factory()->admin()->create();
    $application = RoleApplication::factory()->for(Role::findByName(Role::FIXER))->create();

    app(ReviewRoleApplication::class)->approve($admin, $application);

    expect($application)
        ->status->toBe(ApplicationStatus::Approved)
        ->reviewed_by->toBe($admin->id)
        ->reviewed_at->toEqual(now())
        ->and($application->user()->sole()->hasRole(Role::FIXER))->toBeTrue();
});

it('does not grant the role when an application is declined', function () {
    $application = RoleApplication::factory()->for(Role::findByName(Role::FIXER))->create();

    app(ReviewRoleApplication::class)->decline(User::factory()->admin()->create(), $application);

    expect($application->status)->toBe(ApplicationStatus::Declined)
        ->and($application->user()->sole()->hasRole(Role::FIXER))->toBeFalse();
});

it('refuses to review an application twice', function () {
    $admin = User::factory()->admin()->create();
    $application = RoleApplication::factory()->for(Role::findByName(Role::FIXER))->create();
    app(ReviewRoleApplication::class)->decline($admin, $application);

    expect(fn () => app(ReviewRoleApplication::class)->approve($admin, $application))
        ->toThrow(ValidationException::class)
        ->and($application->user()->sole()->hasRole(Role::FIXER))->toBeFalse();
});

it('stops a reviewer approving a role that outranks them', function () {
    $reviewer = User::factory()->withPermissions(Permission::ReviewApplications)->create();
    $application = RoleApplication::factory()->for(Role::findByName(Role::FIXER))->create();

    expect(fn () => app(ReviewRoleApplication::class)->approve($reviewer, $application))
        ->toThrow(AuthorizationException::class)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Pending);
});

it('stops people without permission reviewing applications', function () {
    $application = RoleApplication::factory()->for(Role::findByName(Role::FIXER))->create();

    expect(fn () => app(ReviewRoleApplication::class)->approve($application->user()->sole(), $application))
        ->toThrow(AuthorizationException::class);
});
