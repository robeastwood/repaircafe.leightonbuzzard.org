<?php

use App\Enums\Permission;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('each admin page needs its own permission and no other', function (Permission $permission, string $route, array $parameters = []) {
    $allowed = User::factory()->withPermissions($permission)->create();
    $everythingElse = User::factory()->withPermissions(
        ...array_filter(Permission::cases(), fn (Permission $case) => $case !== $permission),
    )->create();

    $this->actingAs($allowed)->get(route($route, $parameters))->assertOk();
    $this->actingAs($everythingElse)->get(route($route, $parameters))->assertForbidden();
})->with([
    'all items' => [Permission::ViewAnyItem, 'admin.items.index'],
    'people' => [Permission::ManageUsers, 'admin.users.index'],
    'applications' => [Permission::ReviewApplications, 'admin.applications.index'],
    'roles' => [Permission::ManageRoles, 'admin.roles.index'],
    'add a role' => [Permission::ManageRoles, 'admin.roles.create'],
    'venues' => [Permission::ManageReferenceData, 'admin.lists.index', ['venues']],
    'categories' => [Permission::ManageReferenceData, 'admin.lists.index', ['categories']],
    'skills' => [Permission::ManageReferenceData, 'admin.lists.index', ['skills']],
    'removed records' => [Permission::RestoreRecords, 'admin.removed.index'],
    'reports' => [Permission::ViewReports, 'admin.reports.show'],
    'report download' => [Permission::ViewReports, 'admin.reports.download'],
]);

test('the admin front page is for people with something to administer', function () {
    $this->get(route('admin.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.index'))->assertForbidden();
    $this->actingAs(User::factory()->volunteer()->create())->get(route('admin.index'))->assertForbidden();
    $this->actingAs(User::factory()->withPermissions(Permission::ViewReports)->create())->get(route('admin.index'))->assertOk();
});

test('an unknown list is not found', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin/lists/users')->assertNotFound();
});

test('all items can be searched and filtered', function (Closure $query, bool $found) {
    $owner = User::factory()->create(['name' => 'Olive Owner']);
    $item = Item::factory()->for($owner)->create(['description' => 'Bush radio', 'issue' => 'Crackles']);
    Item::factory()->withoutOwner()->count(2)->create(['description' => 'Lamp', 'issue' => 'Dim']);

    $this->actingAs(User::factory()->fixer()->create())
        ->get(route('admin.items.index', $query($item)))
        ->assertInertia(fn (Assert $page) => $found
            ? $page->has('items', 1)->where('items.0.id', $item->id)->where('items.0.owner', 'Olive Owner')
            : $page->has('items', 0));
})->with([
    'description' => [fn () => ['search' => 'bush'], true],
    'problem' => [fn () => ['search' => 'crackle'], true],
    'owner' => [fn () => ['search' => 'olive'], true],
    'number' => [fn (Item $item) => ['search' => "#{$item->id}"], true],
    'category' => [fn (Item $item) => ['category' => $item->category_id], true],
    'status' => [fn () => ['search' => 'bush', 'status' => 'fixed'], false],
]);

test('removed events and items can be brought back', function () {
    $event = Event::factory()->create();
    $item = Item::factory()->create();
    $event->delete();
    $item->delete();

    $guestLike = User::factory()->withPermissions(Permission::ManageEvents, Permission::ManageItems)->create();
    $this->actingAs($guestLike)->put(route('admin.removed.events.restore', $event))->assertForbidden();
    $this->actingAs($guestLike)->put(route('admin.removed.items.restore', $item))->assertForbidden();

    $this->actingAs(User::factory()->withPermissions(Permission::RestoreRecords)->create());
    $this->get(route('admin.removed.index'))->assertInertia(fn (Assert $page) => $page->has('events', 1)->has('items', 1));
    $this->put(route('admin.removed.events.restore', $event));
    $this->put(route('admin.removed.items.restore', $item));

    $this->assertNotSoftDeleted($event);
    $this->assertNotSoftDeleted($item);
});
