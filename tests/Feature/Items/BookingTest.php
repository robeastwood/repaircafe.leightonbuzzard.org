<?php

use App\Enums\Attendance;
use App\Models\Event;
use App\Models\Item;
use App\Models\Rsvp;
use App\Models\User;

it('books an item in once, however often it is submitted', function () {
    $item = Item::factory()->for($owner = User::factory()->create())->create();
    $event = Event::factory()->create();

    foreach (range(1, 2) as $attempt) {
        $this->actingAs($owner)->post(route('items.bookings.store', $item), ['event_id' => $event->id])->assertSessionHasNoErrors();
    }

    $this->assertDatabaseCount('event_item', 1);
    $this->assertDatabaseCount('event_user', 1);
});

it('does not change the RSVP of a fixer who brings their own item', function () {
    $fixer = User::factory()->fixer()->create();
    $item = Item::factory()->for($fixer)->create();
    $event = Event::factory()->create();
    $event->attendees()->attach($fixer, ['attendance' => Attendance::Fixing]);

    $this->actingAs($fixer)->post(route('items.bookings.store', $item), ['event_id' => $event->id]);

    expect(Rsvp::query()->sole()->attendance)->toBe(Attendance::Fixing);
});

it('asks for the disclaimer before booking in an item imported without one', function () {
    $item = Item::factory()->for($owner = User::factory()->create())->create(['disclaimer_accepted_at' => null]);
    $event = Event::factory()->create();

    $this->actingAs($owner)->post(route('items.bookings.store', $item), ['event_id' => $event->id])
        ->assertSessionHasErrors('disclaimer');
    $this->assertDatabaseEmpty('event_item');

    $this->actingAs($owner)->post(route('items.bookings.store', $item), ['event_id' => $event->id, 'disclaimer' => '1'])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('event_item', 1);
    expect($item->fresh()->disclaimer_accepted_at)->not->toBeNull();
});

it('refuses to book into an event that has finished', function () {
    $item = Item::factory()->for($owner = User::factory()->create())->create();

    $this->actingAs($owner)
        ->post(route('items.bookings.store', $item), ['event_id' => Event::factory()->past()->create()->id])
        ->assertSessionHasErrors('event_id');

    $this->assertDatabaseEmpty('event_item');
});

it('cancels a booking but not one that has been checked in', function () {
    $item = Item::factory()->for($owner = User::factory()->create())->create();
    $event = Event::factory()->create();
    $event->items()->attach($item, ['checked_in_at' => now()]);

    $this->actingAs($owner)->delete(route('items.bookings.destroy', [$item, $event]))->assertSessionHasErrors('event_id');
    $this->assertDatabaseCount('event_item', 1);

    $event->items()->updateExistingPivot($item->id, ['checked_in_at' => null]);

    $this->actingAs($owner)->delete(route('items.bookings.destroy', [$item, $event]))->assertSessionHasNoErrors();
    $this->assertDatabaseEmpty('event_item');
});

it('stops people cancelling someone else\'s booking', function () {
    $item = Item::factory()->create();
    $event = Event::factory()->create();
    $event->items()->attach($item);

    $this->actingAs(User::factory()->volunteer()->create())
        ->delete(route('items.bookings.destroy', [$item, $event]))
        ->assertForbidden();

    $this->assertDatabaseCount('event_item', 1);
});
