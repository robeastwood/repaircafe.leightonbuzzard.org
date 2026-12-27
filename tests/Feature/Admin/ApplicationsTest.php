<?php

use App\Enums\ApplicationStatus;
use App\Enums\Attendance;
use App\Enums\Permission;
use App\Models\Event;
use App\Models\Role;
use App\Models\RoleApplication;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->apply = fn (string $role = Role::FIXER) => RoleApplication::factory()->for(Role::query()->where('name', $role)->sole())->create();
    $this->review = fn (string $decision, RoleApplication ...$applications) => $this->post(route('admin.applications.review'), [
        'decision' => $decision,
        'applications' => array_map(fn (RoleApplication $application) => $application->id, $applications),
    ]);
});

it('shows who is waiting and how often they have helped before', function () {
    $application = ($this->apply)();
    foreach ([Attendance::Fixing, Attendance::Helping, Attendance::Visiting] as $attendance) {
        Event::factory()->past()->create()->attendees()->attach($application->user, ['attendance' => $attendance]);
    }
    Event::factory()->create()->attendees()->attach($application->user, ['attendance' => Attendance::Fixing]);
    RoleApplication::factory()->create()->forceFill(['status' => ApplicationStatus::Declined])->save();

    $this->actingAs($this->admin)->get(route('admin.applications.index'))->assertInertia(fn (Assert $page) => $page
        ->has('applications', 1)
        ->where('applications.0.role', Role::FIXER)
        ->where('applications.0.helped_count', 2)
        ->where('applications.0.can_approve', true));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('applicationsToReview', 1));
});

it('approves several at once', function () {
    [$one, $two, $left] = [($this->apply)(), ($this->apply)(Role::VOLUNTEER), ($this->apply)()];

    $this->actingAs($this->admin);
    ($this->review)('approved', $one, $two)->assertSessionHasNoErrors();

    expect($one->user->fresh()->hasRole(Role::FIXER))->toBeTrue()
        ->and($two->user->fresh()->hasRole(Role::VOLUNTEER))->toBeTrue()
        ->and($one->fresh())->status->toBe(ApplicationStatus::Approved)->reviewed_by->toBe($this->admin->id)
        ->and($left->fresh()->status)->toBe(ApplicationStatus::Pending);
});

it('declines without giving the role', function () {
    $application = ($this->apply)();

    $this->actingAs($this->admin);
    ($this->review)('declined', $application)->assertSessionHasNoErrors();

    expect($application->fresh()->status)->toBe(ApplicationStatus::Declined)
        ->and($application->user->fresh()->roles)->toBeEmpty();
});

it('leaves alone any that have been reviewed already', function () {
    $application = ($this->apply)();
    $application->forceFill(['status' => ApplicationStatus::Declined])->save();

    $this->actingAs($this->admin);
    ($this->review)('approved', $application)->assertSessionHasNoErrors();

    expect($application->user->fresh()->roles)->toBeEmpty();
});

it('approves none if the reviewer lacks access that one of the roles gives', function () {
    [$one, $two] = [($this->apply)(), ($this->apply)(Role::VOLUNTEER)];
    $reviewer = User::factory()->withPermissions(
        Permission::ReviewApplications, Permission::ViewAnyItem, Permission::AddItemNotes, Permission::UpdateItemStatus, Permission::FixAtEvents,
    )->create();

    $this->actingAs($reviewer);
    ($this->review)('approved', $one, $two)->assertForbidden();
    expect($one->fresh()->status)->toBe(ApplicationStatus::Pending)->and($one->user->fresh()->roles)->toBeEmpty();

    ($this->review)('approved', $one)->assertSessionHasNoErrors();
    expect($one->user->fresh()->hasRole(Role::FIXER))->toBeTrue();
});

it('needs the permission and a real decision', function () {
    $application = ($this->apply)();

    $this->actingAs(User::factory()->volunteer()->create());
    ($this->review)('approved', $application)->assertForbidden();
    $this->actingAs($this->admin);
    ($this->review)('pending', $application)->assertSessionHasErrors('decision');

    expect($application->fresh()->status)->toBe(ApplicationStatus::Pending);
});
