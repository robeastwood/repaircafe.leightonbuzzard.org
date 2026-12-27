<?php

use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Event;
use App\Models\Item;
use App\Models\Note;
use App\Models\Rsvp;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function itemDetails(array $overrides = []): array
{
    return [
        'category_id' => Category::factory()->create()->id,
        'description' => 'Desk lamp',
        'issue' => 'Flickers',
        'powered' => 'mains',
        'disclaimer' => '1',
        ...$overrides,
    ];
}

it('requires a verified account', function () {
    $this->get(route('items.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('items.index'))
        ->assertRedirect(route('verification.notice'));
});

it('lists only the signed-in person\'s items', function () {
    $user = User::factory()->fixer()->create();
    $own = Item::factory()->for($user)->create();
    Item::factory()->create();

    $this->actingAs($user)->get(route('items.index'))
        ->assertInertia(fn (Assert $page) => $page->has('items', 1)->where('items.0.id', $own->id));
});

describe('adding an item', function () {
    it('saves the item for its owner and records that they accepted the disclaimer', function () {
        $this->freezeSecond();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('items.store'), itemDetails())->assertRedirect();

        expect(Item::query()->sole())
            ->user_id->toBe($user->id)
            ->status->toBe(ItemStatus::Broken)
            ->disclaimer_accepted_at->toEqual(now());
        $this->assertDatabaseEmpty('event_item');
    });

    it('books it into the chosen event and marks the owner as coming', function () {
        $user = User::factory()->create();
        $event = Event::factory()->create();

        $this->actingAs($user)->post(route('items.store'), itemDetails(['event_id' => $event->id]))->assertRedirect();

        expect(Booking::query()->sole()->event_id)->toBe($event->id)
            ->and(Rsvp::query()->sole())->user_id->toBe($user->id)->attendance->toBe(Attendance::Visiting);
    });

    it('cannot be used to set the status or owner', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('items.store'), itemDetails(['status' => 'fixed', 'user_id' => User::factory()->create()->id]));

        expect(Item::query()->sole())->status->toBe(ItemStatus::Broken)->user_id->toBe($user->id);
    });

    it('rejects incomplete details', function (string $field, mixed $value) {
        $this->actingAs(User::factory()->create())
            ->post(route('items.store'), itemDetails([$field => $value]))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseEmpty('items');
    })->with([
        'disclaimer not accepted' => ['disclaimer', null],
        'no description' => ['description', ''],
        'unknown power source' => ['powered', 'steam'],
        'unknown category' => ['category_id', 999],
    ]);

    it('rejects an event that has finished', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('items.store'), itemDetails(['event_id' => Event::factory()->past()->create()->id]))
            ->assertSessionHasErrors('event_id');

        $this->assertDatabaseEmpty('items');
    });
});

describe('someone else\'s item', function () {
    it('is forbidden to guests', function (string $method, string $route) {
        $item = Item::factory()->create();

        $this->actingAs(User::factory()->create())
            ->call($method, route($route, $item), itemDetails(['event_id' => Event::factory()->create()->id]))
            ->assertForbidden();

        expect($item->fresh())->description->toBe($item->description)->deleted_at->toBeNull();
        $this->assertDatabaseEmpty('event_item');
    })->with([
        'view' => ['GET', 'items.show'],
        'edit form' => ['GET', 'items.edit'],
        'update' => ['PUT', 'items.update'],
        'delete' => ['DELETE', 'items.destroy'],
        'book' => ['POST', 'items.bookings.store'],
    ]);

    it('can be viewed but not changed by a fixer', function () {
        $item = Item::factory()->create();
        $fixer = User::factory()->fixer()->create();

        $this->actingAs($fixer)->get(route('items.show', $item))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('can.update', false)->has('bookableEvents', 0));
        $this->actingAs($fixer)->put(route('items.update', $item), itemDetails())->assertForbidden();
    });
});

it('shows the repair history to the owner', function () {
    $item = Item::factory()->for($owner = User::factory()->create())->create();
    Note::factory()->for($item)->create(['note' => 'Replaced the fuse', 'status_new' => ItemStatus::Fixed]);

    $this->actingAs($owner)->get(route('items.show', $item))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notes.0.note', 'Replaced the fuse')
            ->where('notes.0.new_status', 'Fixed'));
});

it('lets an owner edit an item whose category has been retired', function () {
    $category = Category::factory()->create();
    $item = Item::factory()->for($owner = User::factory()->create())->for($category)->create();
    $category->delete();

    $this->actingAs($owner)
        ->put(route('items.update', $item), itemDetails(['category_id' => $category->id, 'description' => 'Brass lamp']))
        ->assertRedirect(route('items.show', $item));

    expect($item->fresh()->description)->toBe('Brass lamp');
});

it('cancels upcoming bookings when an item is removed', function () {
    $item = Item::factory()->for($owner = User::factory()->create())->create();
    Event::factory()->create()->items()->attach($item);

    $this->actingAs($owner)->delete(route('items.destroy', $item))->assertRedirect(route('items.index'));

    $this->assertSoftDeleted($item);
    $this->assertDatabaseEmpty('event_item');
});
