<?php

use App\Enums\Permission;
use App\Enums\PowerSource;
use App\Models\Category;
use App\Models\Event;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use App\Models\Venue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAs($this->admin = User::factory()->admin()->create()));

describe('roles', function () {
    it('adds, edits and deletes a role', function () {
        $this->post(route('admin.roles.store'), [
            'name' => 'Greeter', 'description' => 'Says hello', 'is_open_to_applications' => '1', 'permissions' => ['events.help'],
        ])->assertRedirect(route('admin.roles.index'));
        $role = Role::query()->where('name', 'Greeter')->sole();
        $person = User::factory()->withRole('Greeter')->create();
        expect($role->is_open_to_applications)->toBeTrue()->and($person->can(Permission::HelpAtEvents))->toBeTrue();

        $this->put(route('admin.roles.update', $role), ['name' => 'Host', 'permissions' => ['events.check-in']])->assertSessionHasNoErrors();
        expect($role->fresh())->name->toBe('Host')->is_open_to_applications->toBeFalse()
            ->and($person->fresh()->can(Permission::HelpAtEvents))->toBeFalse()
            ->and($person->fresh()->can(Permission::CheckInItems))->toBeTrue();

        $this->delete(route('admin.roles.destroy', $role))->assertRedirect(route('admin.roles.index'));
        expect($person->fresh()->can(Permission::CheckInItems))->toBeFalse();
    });

    it('protects the admin role', function () {
        $role = Role::query()->where('is_system', true)->sole();

        $this->get(route('admin.roles.edit', $role))->assertForbidden();
        $this->put(route('admin.roles.update', $role), ['name' => 'Nobody', 'permissions' => []])->assertForbidden();
        $this->delete(route('admin.roles.destroy', $role))->assertForbidden();

        expect($role->fresh()->permissions)->toHaveCount(count(Permission::cases()));
    });

    it('rejects a name already taken and a permission that does not exist', function () {
        $this->post(route('admin.roles.store'), ['name' => Role::FIXER, 'permissions' => ['everything']])
            ->assertSessionHasErrors(['name', 'permissions.0']);
    });

    it('stops a role manager putting access they lack into a role', function () {
        $manager = User::factory()->withPermissions(Permission::ManageRoles)->create();
        $this->actingAs($manager);

        $this->post(route('admin.roles.store'), ['name' => 'Sneaky', 'permissions' => ['users.manage']])->assertForbidden();
        $this->put(route('admin.roles.update', Role::query()->where('name', Role::FIXER)->sole()), ['name' => 'x'])->assertForbidden();

        $this->assertDatabaseMissing('roles', ['name' => 'Sneaky']);
    });
});

describe('lists', function () {
    it('adds and edits an entry in each list', function (string $list, string $model, array $extra) {
        $this->post(route('admin.lists.store', $list), ['name' => 'First', 'description' => '', ...$extra])->assertSessionHasNoErrors();
        $entry = $model::query()->where('name', 'First')->sole();

        $this->put(route('admin.lists.update', [$list, $entry->id]), ['name' => 'Second', 'description' => 'Better', ...$extra])->assertSessionHasNoErrors();
        expect($entry->fresh())->name->toBe('Second')->description->toBe('Better');
        // Saving without changing the name is not a clash with itself.
        $this->put(route('admin.lists.update', [$list, $entry->id]), ['name' => 'Second', ...$extra])->assertSessionHasNoErrors();
        $this->post(route('admin.lists.store', $list), ['name' => 'Second', ...$extra])->assertSessionHasErrors('name');
    })->with([
        'venues' => ['venues', Venue::class, []],
        'categories' => ['categories', Category::class, ['powered' => 'mains']],
        'skills' => ['skills', Skill::class, []],
    ]);

    it('needs to know how a type of item is usually powered', function () {
        $this->post(route('admin.lists.store', 'categories'), ['name' => 'Clocks'])->assertSessionHasErrors('powered');
        $this->post(route('admin.lists.store', 'categories'), ['name' => 'Clocks', 'powered' => 'batteries'])->assertSessionHasNoErrors();

        expect(Category::query()->where('name', 'Clocks')->sole()->powered)->toBe(PowerSource::Batteries);
    });

    it('retires a venue, keeping it for past events, and brings it back', function () {
        $venue = Venue::factory()->create();
        $event = Event::factory()->for($venue)->create();

        $this->delete(route('admin.lists.destroy', ['venues', $venue->id]))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($venue);
        $this->get(route('events.show', $event))->assertInertia(fn (Assert $page) => $page->where('event.venue.name', $venue->name));
        $this->get(route('admin.lists.index', 'venues'))->assertInertia(fn (Assert $page) => $page
            ->has('entries', 1)->where('entries.0.is_removed', true)->where('entries.0.used_count', 1));

        $this->put(route('admin.lists.restore', ['venues', $venue->id]))->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($venue);
    });

    it('removes a skill for good, from the people who had it too', function () {
        $skill = Skill::factory()->create();
        $person = User::factory()->hasAttached($skill)->create();

        $this->delete(route('admin.lists.destroy', ['skills', $skill->id]))->assertSessionHasNoErrors();

        $this->assertModelMissing($skill);
        expect($person->skills()->count())->toBe(0);
        $this->put(route('admin.lists.restore', ['skills', $skill->id]))->assertNotFound();
    });

    it('refuses changes from people without the permission', function () {
        $venue = Venue::factory()->create();
        $this->actingAs(User::factory()->volunteer()->create());

        $this->post(route('admin.lists.store', 'venues'), ['name' => 'x'])->assertForbidden();
        $this->put(route('admin.lists.update', ['venues', $venue->id]), ['name' => 'x'])->assertForbidden();
        $this->delete(route('admin.lists.destroy', ['venues', $venue->id]))->assertForbidden();
        $this->put(route('admin.lists.restore', ['venues', $venue->id]))->assertForbidden();
    });
});
