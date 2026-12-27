<?php

use App\Enums\Permission;
use App\Models\Item;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create(['name' => 'Ada']);
    $this->person = User::factory()->create(['name' => 'Pat Person', 'email' => 'pat@example.com']);
    $this->details = fn (array $overrides = []) => ['name' => 'Pat Person', 'email' => 'pat@example.com', 'roles' => [], ...$overrides];
    $this->roleId = fn (string $name) => Role::query()->where('name', $name)->sole()->id;
});

it('finds people by name, email or role', function (Closure $query) {
    User::factory()->count(2)->create();
    $this->person->assignRole(Role::FIXER);

    $this->actingAs($this->admin)->get(route('admin.users.index', $query->call($this)))
        ->assertInertia(fn (Assert $page) => $page->has('users', 1)->where('users.0.id', $this->person->id)->where('pages.total', 1));
})->with([
    'name' => [fn () => ['search' => 'pat per']],
    'email' => [fn () => ['search' => 'PAT@EXAMPLE']],
    'role' => [fn () => ['role' => ($this->roleId)(Role::FIXER)]],
]);

it('gives and takes away roles', function () {
    $this->actingAs($this->admin);

    $this->put(route('admin.users.update', $this->person), ($this->details)(['roles' => [($this->roleId)(Role::FIXER)]]))->assertSessionHasNoErrors();
    expect($this->person->fresh()->hasRole(Role::FIXER))->toBeTrue();

    $this->put(route('admin.users.update', $this->person), ($this->details)())->assertSessionHasNoErrors();
    expect($this->person->fresh()->roles)->toBeEmpty();
    Notification::assertNothingSent();
});

it('asks for a changed email address to be confirmed again', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $this->person), ($this->details)(['email' => 'new@example.com']))
        ->assertSessionHasNoErrors();

    expect($this->person->fresh())->email->toBe('new@example.com')->email_verified_at->toBeNull();
    Notification::assertSentTo($this->person, VerifyEmail::class);
});

it('refuses an email address someone else has', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $this->person), ($this->details)(['email' => $this->admin->email]))
        ->assertSessionHasErrors('email');
});

it('stops a user manager giving out more access than they have, changing nothing', function () {
    $manager = User::factory()->withPermissions(Permission::ManageUsers)->create();

    $this->actingAs($manager)
        ->put(route('admin.users.update', $this->person), ($this->details)(['name' => 'Changed', 'roles' => [($this->roleId)(Role::ADMIN)]]))
        ->assertForbidden();
    $this->actingAs($manager)
        ->put(route('admin.users.update', $manager), ['name' => $manager->name, 'email' => $manager->email, 'roles' => [($this->roleId)(Role::ADMIN)]])
        ->assertForbidden();

    expect($this->person->fresh())->name->toBe('Pat Person')->roles->toBeEmpty()
        ->and($manager->fresh()->hasRole(Role::ADMIN))->toBeFalse();
});

it('stops a user manager changing or deleting an admin', function () {
    $manager = User::factory()->withPermissions(Permission::ManageUsers)->create();
    User::factory()->admin()->create();
    $this->actingAs($manager);

    $this->put(route('admin.users.update', $this->admin), ['name' => 'x', 'email' => 'x@example.com'])->assertForbidden();
    $this->delete(route('admin.users.destroy', $this->admin))->assertForbidden();
    $this->get(route('admin.users.edit', $this->admin))
        ->assertInertia(fn (Assert $page) => $page->where('can', ['update' => false, 'delete' => false]));
});

it('keeps at least one admin', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $this->admin), ['name' => 'Ada', 'email' => $this->admin->email, 'roles' => []])
        ->assertSessionHasErrors('roles');

    expect($this->admin->fresh()->hasRole(Role::ADMIN))->toBeTrue();
});

it('deletes an account but keeps its items, and not your own', function () {
    $item = Item::factory()->for($this->person)->create();
    User::factory()->admin()->create();
    $this->actingAs($this->admin);

    $this->delete(route('admin.users.destroy', $this->person))->assertRedirect(route('admin.users.index'));
    $this->assertModelMissing($this->person);
    expect($item->fresh()->user_id)->toBeNull();

    $this->delete(route('admin.users.destroy', $this->admin))->assertForbidden();
});
