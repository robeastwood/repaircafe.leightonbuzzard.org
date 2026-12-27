<?php

use App\Enums\ItemStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Item;
use App\Models\Note;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-07-25 12:00');
    $this->item = Item::factory()->create();
    $this->fixer = User::factory()->fixer()->create(['name' => 'Fred Fixer']);
    $this->record = fn (User $as, array $input) => $this->actingAs($as)->post(route('items.notes.store', $this->item), $input);
    $this->checkInto = function (string $date, ?ItemStatus $outcome = null) {
        $event = Event::factory()->create(['starts_at' => "$date 10:30", 'ends_at' => "$date 13:30"]);
        $event->items()->attach($this->item, ['checked_in_at' => "$date 11:00:00", 'outcome' => $outcome]);

        return $event->bookings()->sole();
    };
});

it('records a note with a new status', function () {
    ($this->record)($this->fixer, ['note' => 'New fuse', 'status' => 'fixed'])->assertSessionHasNoErrors();

    expect(Note::query()->sole())
        ->note->toBe('New fuse')
        ->user_id->toBe($this->fixer->id)
        ->status_orig->toBe(ItemStatus::Broken)
        ->status_new->toBe(ItemStatus::Fixed)
        ->and($this->item->refresh()->status)->toBe(ItemStatus::Fixed);
});

it('leaves the status alone when none is chosen', function () {
    $this->item->forceFill(['status' => ItemStatus::Fixed])->save();

    ($this->record)($this->fixer, ['note' => 'Collected', 'status' => ''])->assertSessionHasNoErrors();

    expect($this->item->refresh()->status)->toBe(ItemStatus::Fixed)
        ->and(Note::query()->sole()->status_new)->toBe(ItemStatus::Fixed);
});

it('accepts a new status without a note, but not nothing at all', function () {
    ($this->record)($this->fixer, ['note' => '', 'status' => ''])->assertSessionHasErrors('note');
    ($this->record)($this->fixer, ['note' => 'x', 'status' => 'exploded'])->assertSessionHasErrors('status');
    $this->assertDatabaseEmpty('notes');

    ($this->record)($this->fixer, ['note' => '', 'status' => 'assessed'])->assertSessionHasNoErrors();
    expect($this->item->refresh()->status)->toBe(ItemStatus::Assessed);
});

it('lets an owner comment but not change the status or the outcome', function () {
    $booking = ($this->checkInto)('2026-07-25');

    ($this->record)($this->item->user, ['note' => 'Fixed!', 'status' => 'fixed'])->assertSessionHasErrors('status');
    ($this->record)($this->item->user, ['note' => 'It smells of burning too'])->assertSessionHasNoErrors();

    expect($this->item->refresh()->status)->toBe(ItemStatus::Broken)
        ->and($booking->refresh()->outcome)->toBeNull();
});

it('refuses a stranger', function () {
    ($this->record)(User::factory()->create(), ['note' => 'Hello'])->assertForbidden();

    $this->assertDatabaseEmpty('notes');
});

describe('the outcome of an event', function () {
    it('follows the latest status on the day', function () {
        $booking = ($this->checkInto)('2026-07-25');

        ($this->record)($this->fixer, ['status' => 'assessed']);
        ($this->record)($this->fixer, ['status' => 'fixed']);

        expect($booking->refresh()->outcome)->toBe(ItemStatus::Fixed);
    });

    it('is filled in by a note written up to three days later, if there is none yet', function (string $now, ?ItemStatus $before, ?ItemStatus $after) {
        $booking = ($this->checkInto)('2026-07-25', $before);

        $this->travelTo($now);
        ($this->record)($this->fixer, ['status' => 'fixed']);

        expect($booking->refresh()->outcome)->toBe($after);
    })->with([
        'three days later' => ['2026-07-28 23:59', null, ItemStatus::Fixed],
        'four days later' => ['2026-07-29 00:00', null, null],
        'already known' => ['2026-07-26 09:00', ItemStatus::AwaitingParts, ItemStatus::AwaitingParts],
    ]);

    it('belongs to the latest event the item was checked in at', function () {
        $first = ($this->checkInto)('2026-06-27', ItemStatus::AwaitingParts);
        $second = ($this->checkInto)('2026-07-25');
        Event::factory()->create(['starts_at' => '2026-08-29 10:30', 'ends_at' => '2026-08-29 13:30'])->items()->attach($this->item);

        ($this->record)($this->fixer, ['status' => 'fixed']);

        expect($first->refresh()->outcome)->toBe(ItemStatus::AwaitingParts)
            ->and($second->refresh()->outcome)->toBe(ItemStatus::Fixed)
            ->and(Booking::query()->whereNotNull('outcome')->count())->toBe(2);
    });
});

it('names the owner and repairer to people who help at events only', function () {
    $booking = ($this->checkInto)('2026-07-25');
    $booking->update(['repairer_id' => $this->fixer->id]);

    $this->actingAs($this->fixer)->get(route('items.show', $this->item))->assertInertia(fn (Assert $page) => $page
        ->where('item.owner', $this->item->user->name)
        ->where('item.bookings.0.repairer.name', 'Fred Fixer')
        ->where('can.updateStatus', true));
    $this->actingAs($this->item->user)->get(route('items.show', $this->item))->assertInertia(fn (Assert $page) => $page
        ->missing('item.owner')
        ->where('item.bookings.0.repairer', null)
        ->where('can.updateStatus', false)
        ->where('can.addNote', true));
});
