<?php

use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Models\Event;
use App\Models\Item;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('available skills come only from people attending this event as fixers', function () {
    $event = Event::factory()->create();
    $attend = function (Event $event, Attendance $attendance, string ...$skills) {
        $user = User::factory()->create();
        $user->skills()->attach(array_map(fn (string $name) => Skill::query()->firstOrCreate(['name' => $name])->id, $skills));
        $event->attendees()->attach($user, ['attendance' => $attendance]);
    };
    $attend($event, Attendance::Fixing, 'Woodwork', 'Electronics');
    $attend($event, Attendance::Fixing, 'Electronics');
    $attend($event, Attendance::Helping, 'Baking');
    $attend(Event::factory()->create(), Attendance::Fixing, 'Clocks');

    expect($event->availableSkills()->pluck('name')->all())->toBe(['Electronics', 'Woodwork']);
});

test('upcoming events include one in progress and exclude finished ones, soonest first', function () {
    $this->travelTo('2026-07-25 12:00');
    $later = Event::factory()->create(['starts_at' => '2026-09-26 10:30', 'ends_at' => '2026-09-26 13:30']);
    $now = Event::factory()->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);
    Event::factory()->create(['starts_at' => '2026-07-25 08:00', 'ends_at' => '2026-07-25 11:59']);

    expect(Event::query()->upcoming()->pluck('id')->all())->toBe([$now->id, $later->id]);
});

test('an item can only be booked into an event once', function () {
    $event = Event::factory()->create();
    $item = Item::factory()->create();
    $event->items()->attach($item);

    expect(fn () => $event->items()->attach($item))->toThrow(UniqueConstraintViolationException::class);
});

test('a booking exposes its check-in time and outcome', function () {
    $event = Event::factory()->create();
    $event->items()->attach(Item::factory()->create(), [
        'checked_in_at' => '2026-07-25 10:45:00',
        'outcome' => ItemStatus::Fixed,
    ]);

    $booking = $event->items()->sole()->booking;

    expect($booking->checked_in_at->format('H:i'))->toBe('10:45')
        ->and($booking->outcome)->toBe(ItemStatus::Fixed);
});

test('an item keeps its history when its owner deletes their account', function () {
    $owner = User::factory()->create();
    $item = Item::factory()->for($owner)->create();

    $owner->delete();

    expect($item->fresh())->not->toBeNull()->user_id->toBeNull();
});
