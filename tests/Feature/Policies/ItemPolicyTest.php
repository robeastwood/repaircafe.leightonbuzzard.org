<?php

use App\Enums\Permission;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;

test('a guest can view their own item but not someone else\'s', function () {
    $guest = User::factory()->create();
    $own = Item::factory()->for($guest)->create();
    $other = Item::factory()->create();

    expect($guest->can('view', $own))->toBeTrue()
        ->and($guest->can('view', $other))->toBeFalse();
});

test('a guest cannot view an item that has no owner', function () {
    $item = Item::factory()->withoutOwner()->create();

    expect(User::factory()->create()->can('view', $item))->toBeFalse();
});

test('item lists only include what the person may see', function () {
    $guest = User::factory()->create();
    $own = Item::factory()->for($guest)->create();
    Item::factory()->create();
    Item::factory()->withoutOwner()->create();

    expect(Item::query()->visibleTo($guest)->pluck('id')->all())->toBe([$own->id])
        ->and(Item::query()->visibleTo(User::factory()->fixer()->create())->count())->toBe(3);
});

test('an owner can add notes to their item but not change its status', function () {
    $guest = User::factory()->create();
    $item = Item::factory()->for($guest)->create();

    expect($guest->can('addNote', $item))->toBeTrue()
        ->and($guest->can('updateStatus', $item))->toBeFalse();
});

test('a guest cannot change someone else\'s item', function (string $ability) {
    $item = Item::factory()->create();

    expect(User::factory()->create()->can($ability, $item))->toBeFalse();
})->with(['update', 'delete', 'restore', 'addNote', 'updateStatus']);

test('an owner can delete an item until it has been checked in at an event', function () {
    $guest = User::factory()->create();
    $item = Item::factory()->for($guest)->create();
    $event = Event::factory()->create();
    $event->items()->attach($item);

    expect($guest->can('delete', $item))->toBeTrue();

    $event->items()->updateExistingPivot($item->id, ['checked_in_at' => now()]);

    expect($guest->can('delete', $item))->toBeFalse();
});

test('managing items allows deleting one that has been checked in', function () {
    $item = Item::factory()->create();
    Event::factory()->create()->items()->attach($item, ['checked_in_at' => now()]);
    $manager = User::factory()->withPermissions(Permission::ManageItems)->create();

    expect($manager->can('delete', $item))->toBeTrue();
});
