<?php

use App\Enums\Permission;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use App\Models\Venue;
use Inertia\Testing\AssertableInertia as Assert;

function eventDetails(array $overrides = []): array
{
    return [
        'venue_id' => Venue::factory()->create()->id,
        'date' => '2026-07-25',
        'start_time' => '10:30',
        'end_time' => '13:30',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->travelTo('2026-07-01 12:00');
    $this->manager = User::factory()->withPermissions(Permission::ManageEvents)->create();
});

it('adds an event at the time typed in, in summer and in winter', function (string $date) {
    $this->actingAs($this->manager)
        ->post(route('events.store'), eventDetails(['date' => $date]))
        ->assertRedirect(route('events.show', $event = Event::query()->sole()));

    expect($event->starts_at->format('Y-m-d H:i'))->toBe("$date 10:30")
        ->and($event->ends_at->format('Y-m-d H:i'))->toBe("$date 13:30");
    $this->assertDatabaseHas('events', ['starts_at' => "$date 10:30:00"]);
})->with(['summer' => '2026-07-25', 'winter' => '2027-01-23', 'today' => '2026-07-01']);

it('rejects bad details', function (array $details, string $field) {
    $this->actingAs($this->manager)->post(route('events.store'), eventDetails($details))->assertSessionHasErrors($field);

    $this->assertDatabaseEmpty('events');
})->with([
    'a date in the past' => [['date' => '2026-06-30'], 'date'],
    'something that is not a date' => [['date' => 'soon'], 'date'],
    'ending before it starts' => [['end_time' => '10:00'], 'end_time'],
    'ending as it starts' => [['end_time' => '10:30'], 'end_time'],
    'an unknown venue' => [['venue_id' => 999], 'venue_id'],
]);

it('does not offer or accept a retired venue, except for an event already there', function () {
    $retired = Venue::factory()->create();
    $event = Event::factory()->for($retired)->create();
    $retired->delete();
    $details = eventDetails(['venue_id' => $retired->id]);
    $this->actingAs($this->manager);

    $this->get(route('events.create'))->assertInertia(fn (Assert $page) => $page->where('venues', fn ($venues) => $venues->pluck('id')->doesntContain($retired->id)));
    $this->post(route('events.store'), $details)->assertSessionHasErrors('venue_id');

    $this->get(route('events.edit', $event))->assertInertia(fn (Assert $page) => $page->where('venues', fn ($venues) => $venues->pluck('id')->contains($retired->id)));
    $this->put(route('events.update', $event), $details)->assertSessionHasNoErrors();
});

it('edits an event, showing its times as they were typed in', function () {
    $event = Event::factory()->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);
    $this->actingAs($this->manager);

    $this->get(route('events.edit', $event))->assertInertia(fn (Assert $page) => $page
        ->where('values', ['venue_id' => $event->venue_id, 'date' => '2026-07-25', 'start_time' => '10:30', 'end_time' => '13:30']));

    $this->put(route('events.update', $event), eventDetails(['date' => '2026-07-26', 'start_time' => '11:00']))
        ->assertRedirect(route('events.show', $event));
    expect($event->refresh()->starts_at->format('Y-m-d H:i'))->toBe('2026-07-26 11:00');
});

it('allows a finished event to be corrected but not an upcoming one to be moved into the past', function () {
    $details = eventDetails(['date' => '2026-06-20']);
    $finished = Event::factory()->create(['starts_at' => '2026-06-27 10:30', 'ends_at' => '2026-06-27 13:30']);
    $upcoming = Event::factory()->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);
    $this->actingAs($this->manager);

    $this->put(route('events.update', $finished), $details)->assertSessionHasNoErrors();
    $this->put(route('events.update', $upcoming), $details)->assertSessionHasErrors('date');
});

it('cancels an event, unless items have been checked in there', function () {
    $event = Event::factory()->create();
    $event->items()->attach(Item::factory()->create(), ['checked_in_at' => now()]);
    $this->actingAs($this->manager);

    $this->delete(route('events.destroy', $event))->assertForbidden();
    $event->bookings()->update(['checked_in_at' => null]);

    $this->delete(route('events.destroy', $event))->assertRedirect(route('events.index'));
    $this->assertSoftDeleted($event);
    $this->get(route('events.show', $event))->assertNotFound();
});

it('keeps an owner\'s item page working after the event it was booked into is cancelled', function () {
    $event = Event::factory()->create();
    $event->items()->attach($item = Item::factory()->create());
    $event->delete();

    $this->actingAs($item->user)->get(route('items.show', $item))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('item.bookings', 0));
});

it('is closed to people who do not manage events', function (?string $role) {
    $event = Event::factory()->create();
    $this->actingAs($role ? User::factory()->withRole($role)->create() : User::factory()->create());

    $this->get(route('events.create'))->assertForbidden();
    $this->post(route('events.store'), eventDetails())->assertForbidden();
    $this->get(route('events.edit', $event))->assertForbidden();
    $this->put(route('events.update', $event), eventDetails())->assertForbidden();
    $this->delete(route('events.destroy', $event))->assertForbidden();
})->with(['guest' => null, 'fixer' => 'Fixer', 'volunteer' => 'Volunteer']);

it('lists past events separately, latest first', function () {
    $older = Event::factory()->create(['starts_at' => '2026-05-01 10:30', 'ends_at' => '2026-05-01 13:30']);
    $newer = Event::factory()->create(['starts_at' => '2026-06-01 10:30', 'ends_at' => '2026-06-01 13:30']);
    $upcoming = Event::factory()->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);

    $this->get(route('events.index', ['past' => 1]))->assertInertia(fn (Assert $page) => $page
        ->has('events', 2)->where('events.0.id', $newer->id)->where('events.1.id', $older->id)->where('canCreate', false));
    $this->get(route('events.index'))->assertInertia(fn (Assert $page) => $page
        ->has('events', 1)->where('events.0.id', $upcoming->id));
});

it('splits a long list of events into pages', function () {
    Event::factory()->past()->count(21)->for(Venue::factory())->create();

    $this->get(route('events.index', ['past' => 1]))->assertInertia(fn (Assert $page) => $page
        ->has('events', 20)
        ->where('previousPage', null)
        ->where('nextPage', fn (string $url) => str_contains($url, 'past=1') && str_contains($url, 'page=2')));
});

it('shows the tools for running an event only to people who may use them', function (?string $role, array $expected) {
    $user = $role ? User::factory()->withRole($role)->create() : User::factory()->create();

    $this->actingAs($user)->get(route('events.show', Event::factory()->create()))
        ->assertInertia(fn (Assert $page) => $page->where('can', fn ($can) => $can->filter()->keys()->all() === $expected));
})->with([
    'guest' => [null, []],
    'fixer' => ['Fixer', ['viewItems']],
    'volunteer' => ['Volunteer', ['checkIn', 'viewItems', 'printCards']],
    'admin' => ['Admin', ['checkIn', 'viewItems', 'printCards', 'email', 'update', 'delete']],
]);
