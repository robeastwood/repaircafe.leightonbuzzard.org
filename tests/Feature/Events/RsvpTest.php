<?php

use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Models\Event;
use App\Models\Item;
use App\Models\Rsvp;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('records how someone is attending, and lets them change it', function () {
    $volunteer = User::factory()->volunteer()->create();
    $event = Event::factory()->create();

    $this->actingAs($volunteer)->put(route('events.rsvp.update', $event), ['attendance' => 'visiting']);
    $this->actingAs($volunteer)->put(route('events.rsvp.update', $event), ['attendance' => 'helping']);

    expect(Rsvp::query()->sole()->attendance)->toBe(Attendance::Helping);
});

it('only lets approved people sign up to help or fix', function (Closure $person, string $attendance) {
    $this->actingAs($person())
        ->put(route('events.rsvp.update', Event::factory()->create()), ['attendance' => $attendance])
        ->assertSessionHasErrors('attendance');

    $this->assertDatabaseEmpty('event_user');
})->with([
    'guest helping' => [fn () => User::factory()->create(), 'helping'],
    'guest fixing' => [fn () => User::factory()->create(), 'fixing'],
    'volunteer fixing' => [fn () => User::factory()->volunteer()->create(), 'fixing'],
]);

it('refuses changes once an event has finished', function (string $method, string $route) {
    $user = User::factory()->create();
    $event = Event::factory()->past()->create();
    $event->attendees()->attach($user, ['attendance' => Attendance::Visiting]);

    $this->actingAs($user)
        ->call($method, route($route, $event), ['attendance' => 'visiting'])
        ->assertSessionHasErrors('attendance');

    $this->assertDatabaseCount('event_user', 1);
})->with([['PUT', 'events.rsvp.update'], ['DELETE', 'events.rsvp.destroy']]);

it('cancels only that person\'s bookings that are not checked in when they cannot come', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $event->attendees()->attach($user, ['attendance' => Attendance::Visiting]);
    [$booked, $checkedIn] = Item::factory()->count(2)->for($user)->create();
    $someoneElses = Item::factory()->create();
    $event->items()->attach([$booked->id, $someoneElses->id]);
    $event->items()->attach($checkedIn, ['checked_in_at' => now()]);

    $this->actingAs($user)->delete(route('events.rsvp.destroy', $event))->assertSessionHasNoErrors();

    expect($event->bookings()->orderBy('item_id')->pluck('item_id')->all())->toBe([$checkedIn->id, $someoneElses->id]);
    $this->assertDatabaseEmpty('event_user');
});

it('shows names to the team and numbers to everyone else', function () {
    $event = Event::factory()->create();
    $event->attendees()->attach($fixer = User::factory()->fixer()->create(['name' => 'Fred Fixer']), ['attendance' => Attendance::Fixing]);

    $this->actingAs(User::factory()->create())->get(route('events.show', $event))
        ->assertInertia(fn (Assert $page) => $page->where('team', null)->where('event.fixers_count', 1)->has('attendanceOptions', 1));
    $this->actingAs($fixer)->get(route('events.show', $event))
        ->assertInertia(fn (Assert $page) => $page->where('team.fixers', ['Fred Fixer'])->where('event.my_attendance', 'fixing')->has('attendanceOptions', 2));
});

it('offers only items that still need repair and are not booked in', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $available = Item::factory()->for($user)->create();
    Item::factory()->for($user)->status(ItemStatus::Fixed)->create();
    $event->items()->attach(Item::factory()->for($user)->create());

    $this->actingAs($user)->get(route('events.show', $event))
        ->assertInertia(fn (Assert $page) => $page->has('myItems', 1)->has('bookableItems', 1)->where('bookableItems.0.id', $available->id));
});
