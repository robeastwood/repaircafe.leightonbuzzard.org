<?php

use App\Enums\Attendance;
use App\Enums\Permission;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->event = Event::factory()->create();
    $this->item = Item::factory()->for(User::factory()->create(['name' => 'Olive Owner']))->create();
    $this->event->items()->attach($this->item);
    $this->fixer = User::factory()->fixer()->create(['name' => 'Fred']);
    $this->volunteer = User::factory()->volunteer()->create();
    $this->assign = fn (User $as, ?User $repairer) => $this->actingAs($as)->put(
        route('events.items.repairer', [$this->event, $this->item]),
        ['repairer_id' => $repairer?->id],
    );
    $this->repairerId = fn () => Booking::query()->sole()->repairer_id;
});

it('lists the items at this event for people who may see them', function () {
    Event::factory()->create()->items()->attach(Item::factory()->create());
    $this->event->items()->attach($removed = Item::factory()->create());
    $removed->delete();

    $this->actingAs($this->fixer)->get(route('events.items.index', $this->event))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 1)
            ->where('items.0.id', $this->item->id)
            ->where('items.0.owner', 'Olive Owner')
            ->where('can', ['assign' => false, 'take' => true]));

    $this->actingAs($this->item->user)->get(route('events.items.index', $this->event))->assertForbidden();
});

it('lets a fixer take a free item and hand it back', function () {
    ($this->assign)($this->fixer, $this->fixer)->assertSessionHasNoErrors();
    expect(($this->repairerId)())->toBe($this->fixer->id);

    ($this->assign)($this->fixer, null)->assertSessionHasNoErrors();
    expect(($this->repairerId)())->toBeNull();
});

it('stops a fixer taking, handing back or giving away an item someone else has', function () {
    $other = User::factory()->fixer()->create();
    $this->event->attendees()->attach([$this->fixer->id, $other->id], ['attendance' => Attendance::Fixing]);
    Booking::query()->update(['repairer_id' => $other->id]);

    ($this->assign)($this->fixer, $this->fixer)->assertSessionHasErrors('repairer_id');
    ($this->assign)($this->fixer, null)->assertForbidden();
    ($this->assign)($this->fixer, $other)->assertForbidden();

    expect(($this->repairerId)())->toBe($other->id);
});

it('lets people running check-in choose any fixer at the event', function () {
    $other = User::factory()->fixer()->create();
    $this->event->attendees()->attach([$this->fixer->id, $other->id], ['attendance' => Attendance::Fixing]);

    ($this->assign)($this->volunteer, $this->fixer)->assertSessionHasNoErrors();
    ($this->assign)($this->volunteer, $other)->assertSessionHasNoErrors();
    expect(($this->repairerId)())->toBe($other->id);

    ($this->assign)($this->volunteer, null)->assertSessionHasNoErrors();
    expect(($this->repairerId)())->toBeNull();
});

it('refuses to give an item to someone who is not fixing at the event', function () {
    $this->event->attendees()->attach($this->fixer, ['attendance' => Attendance::Visiting]);

    ($this->assign)($this->volunteer, $this->fixer)->assertSessionHasErrors('repairer_id');
    ($this->assign)($this->volunteer, $this->volunteer)->assertSessionHasErrors('repairer_id');
    expect(($this->repairerId)())->toBeNull();
});

it('refuses guests, and items that are not booked into the event', function () {
    ($this->assign)($this->item->user, $this->item->user)->assertForbidden();

    $this->actingAs($this->fixer)
        ->put(route('events.items.repairer', [Event::factory()->create(), $this->item]), ['repairer_id' => $this->fixer->id])
        ->assertNotFound();
});

describe('item cards', function () {
    it('shows a card for every item at the event, or just the one asked for', function () {
        $walkIn = Item::factory()->withoutOwner()->create(['visitor_name' => 'Alf']);
        $this->event->items()->attach($walkIn);
        $this->actingAs($this->volunteer);

        $this->get(route('events.cards', $this->event))->assertInertia(fn (Assert $page) => $page
            ->has('items', 2)->where('items.0.owner', 'Olive Owner')->where('items.1.owner', 'Alf'));
        $this->get(route('events.cards', [$this->event, 'item' => $walkIn->id]))->assertInertia(fn (Assert $page) => $page
            ->has('items', 1)->where('items.0.id', $walkIn->id));
    });

    it('is only for people who print cards', function () {
        $this->actingAs($this->fixer)->get(route('events.cards', $this->event))->assertForbidden();
        $this->actingAs(User::factory()->withPermissions(Permission::PrintItemCards)->create())
            ->get(route('events.cards', $this->event))->assertOk();
    });
});
