<?php

use App\Enums\ApplicationStatus;
use App\Models\Role;
use App\Models\RoleApplication;
use App\Models\Skill;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('offers the roles that are open to applications and shows where the person stands', function () {
    $user = User::factory()->volunteer()->create();
    RoleApplication::factory()->for($user)->for(Role::query()->where('name', Role::FIXER)->sole())->create();

    $this->actingAs($user)->get(route('volunteering.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('roles', 2)
            ->where('roles.0.name', Role::FIXER)->where('roles.0.state', 'pending')
            ->where('roles.1.name', Role::VOLUNTEER)->where('roles.1.state', 'held'));
});

it('records an application without granting the role', function () {
    $user = User::factory()->create();
    $fixer = Role::query()->where('name', Role::FIXER)->sole();

    $this->actingAs($user)
        ->post(route('volunteering.apply'), ['role_id' => $fixer->id, 'message' => 'I mend clocks', 'status' => 'approved'])
        ->assertSessionHasNoErrors();

    expect(RoleApplication::query()->sole())
        ->user_id->toBe($user->id)
        ->message->toBe('I mend clocks')
        ->status->toBe(ApplicationStatus::Pending)
        ->and($user->fresh()->roles)->toBeEmpty();
});

it('refuses applications that make no sense', function (Closure $arrange) {
    $user = User::factory()->create();
    $roleId = $arrange($user);
    $before = RoleApplication::query()->count();

    $this->actingAs($user)->post(route('volunteering.apply'), ['role_id' => $roleId])->assertSessionHasErrors('role_id');

    expect(RoleApplication::query()->count())->toBe($before);
})->with([
    'admin role is not open' => [fn (User $user) => Role::query()->where('name', Role::ADMIN)->sole()->id],
    'already has the role' => [function (User $user) {
        $user->assignRole(Role::FIXER);

        return Role::query()->where('name', Role::FIXER)->sole()->id;
    }],
    'already applied' => [fn (User $user) => RoleApplication::factory()->for($user)
        ->for(Role::query()->where('name', Role::FIXER)->sole())->create()->role_id],
]);

it('withdraws only the person\'s own pending application', function () {
    $fixer = Role::query()->where('name', Role::FIXER)->sole();
    $own = RoleApplication::factory()->for($user = User::factory()->create())->for($fixer)->create();
    $other = RoleApplication::factory()->for($fixer)->create();

    $this->actingAs($user)->delete(route('volunteering.withdraw', $fixer))->assertSessionHasNoErrors();

    $this->assertModelMissing($own);
    $this->assertModelExists($other);
});

it('saves skills, including removing the last one', function () {
    $user = User::factory()->create();
    [$sewing, $clocks] = Skill::factory()->count(2)->create();
    $user->skills()->attach($sewing);

    $this->actingAs($user)->put(route('volunteering.skills'), ['skills' => [$clocks->id]]);
    expect($user->skills()->pluck('skills.id')->all())->toBe([$clocks->id]);

    $this->actingAs($user)->put(route('volunteering.skills'));
    expect($user->skills()->count())->toBe(0);
});
