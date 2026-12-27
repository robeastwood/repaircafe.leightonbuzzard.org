<?php

use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Event;
use App\Models\Item;
use App\Models\Rsvp;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function walkInDetails(array $overrides = []): array
{
    return [
        'name' => 'Wanda Walkin',
        'email' => 'wanda@example.com',
        'category_id' => Category::factory()->create()->id,
        'description' => 'Toaster',
        'issue' => 'Will not pop up',
        'powered' => 'mains',
        'disclaimer' => '1',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->travelTo('2026-07-25 11:00');
    $this->event = Event::factory()->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);
    $this->volunteer = User::factory()->volunteer()->create(['name' => 'Vera']);
});

it('is only for people who check items in', function (?string $role) {
    $item = Item::factory()->create();
    $this->event->items()->attach($item);
    $this->actingAs($role ? User::factory()->withRole($role)->create() : $item->user);

    $this->get(route('events.check-in.index', $this->event))->assertForbidden();
    $this->put(route('events.check-in.store', [$this->event, $item]))->assertForbidden();
    $this->delete(route('events.check-in.destroy', [$this->event, $item]))->assertForbidden();
    $this->get(route('events.walk-in.create', $this->event))->assertForbidden();
    $this->post(route('events.walk-in.store', $this->event), walkInDetails())->assertForbidden();

    expect(Booking::query()->sole()->checked_in_at)->toBeNull();
})->with(['guest' => null, 'fixer' => 'Fixer']);

it('redirects the old check-in address', function () {
    $this->get("/events/{$this->event->id}/checkin")->assertRedirect("/events/{$this->event->id}/check-in");
});

describe('finding visitors', function () {
    it('starts with everyone booked in, and only what they booked', function () {
        $booked = Item::factory()->for(User::factory()->create(['name' => 'Bella']))->create();
        Item::factory()->for($booked->user)->create();
        $nameless = Item::factory()->withoutOwner()->create(['visitor_name' => 'Alf']);
        Item::factory()->create();
        $this->event->items()->attach([$booked->id, $nameless->id]);

        $this->actingAs($this->volunteer)->get(route('events.check-in.index', $this->event))
            ->assertInertia(fn (Assert $page) => $page
                ->has('visitors', 2)
                ->where('visitors.0.name', 'Alf')
                ->where('visitors.0.id', null)
                ->where('visitors.1.name', 'Bella')
                ->has('visitors.1.items', 1)
                ->where('visitors.1.items.0.id', $booked->id)
                ->where('visitors.1.items.0.is_booked', true));
    });

    it('finds anyone by name, email or item number', function (Closure $search) {
        $person = User::factory()->create(['name' => 'Bella Booker', 'email' => 'bb@example.com']);
        $item = Item::factory()->for($person)->create();
        Item::factory()->create();

        $this->actingAs($this->volunteer)
            ->get(route('events.check-in.index', [$this->event, 'search' => $search($item)]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('visitors', 1)
                ->where('visitors.0.id', $person->id)
                ->where('visitors.0.items.0.id', $item->id)
                ->where('visitors.0.items.0.is_booked', false));
    })->with([
        'part of a name' => [fn () => 'booker'],
        'an email address' => [fn () => 'BB@example.com'],
        'an item number' => [fn (Item $item) => (string) $item->id],
        'an item number with a hash' => [fn (Item $item) => "#{$item->id}"],
    ]);

    it('takes a number to mean an item, not part of an email address', function () {
        $item = Item::factory()->create();
        User::factory()->count(2)->sequence(fn ($sequence) => ['email' => "{$sequence->index}-{$item->id}@example.com"])->create();

        $this->actingAs($this->volunteer)->get(route('events.check-in.index', [$this->event, 'search' => $item->id]))
            ->assertInertia(fn (Assert $page) => $page->has('visitors', 1)->where('visitors.0.id', $item->user_id));
    });

    it('puts the item that was asked for first', function () {
        $person = User::factory()->create();
        [$first, $second, $third] = Item::factory()->for($person)->count(3)->create();

        $this->actingAs($this->volunteer)->get(route('events.check-in.index', [$this->event, 'search' => $second->id]))
            ->assertInertia(fn (Assert $page) => $page->where('visitors.0.items', fn ($items) => $items->pluck('id')->all() === [$second->id, $first->id, $third->id]));
    });

    it('finds people with nothing registered, and leaves out items already dealt with', function () {
        $person = User::factory()->create(['name' => 'Fiona Finished']);
        $fixed = Item::factory()->for($person)->status(ItemStatus::Fixed)->create();
        $this->actingAs($this->volunteer);

        $this->get(route('events.check-in.index', [$this->event, 'search' => 'Fiona']))
            ->assertInertia(fn (Assert $page) => $page->has('visitors', 1)->has('visitors.0.items', 0));
        // Unless they ask for that very item: it may have broken again.
        $this->get(route('events.check-in.index', [$this->event, 'search' => $fixed->id]))
            ->assertInertia(fn (Assert $page) => $page->has('visitors.0.items', 1));
    });

    it('finds visitors who have no account', function () {
        Item::factory()->withoutOwner()->create(['visitor_name' => 'Alf Anon']);
        Item::factory()->withoutOwner()->create(['visitor_name' => null]);

        $this->actingAs($this->volunteer)->get(route('events.check-in.index', [$this->event, 'search' => 'anon']))
            ->assertInertia(fn (Assert $page) => $page->has('visitors', 1)->where('visitors.0.name', 'Alf Anon'));
    });
});

describe('checking in', function () {
    it('records when a booked item arrived, and does not move the time if repeated', function () {
        $this->event->items()->attach($item = Item::factory()->create());
        $this->actingAs($this->volunteer);

        $this->put(route('events.check-in.store', [$this->event, $item]))->assertSessionHasNoErrors();
        $this->travel(5)->minutes();
        $this->put(route('events.check-in.store', [$this->event, $item]))->assertSessionHasNoErrors();

        expect(Booking::query()->sole()->checked_in_at->format('H:i'))->toBe('11:00');
    });

    it('books in an item brought without a booking, and notes that its owner came', function () {
        $item = Item::factory()->create();

        $this->actingAs($this->volunteer)->put(route('events.check-in.store', [$this->event, $item]));

        expect(Booking::query()->sole())->item_id->toBe($item->id)->checked_in_at->not->toBeNull()
            ->and(Rsvp::query()->sole())->user_id->toBe($item->user_id)->attendance->toBe(Attendance::Visiting);
    });

    it('needs the visitor to accept the disclaimer if there is no record of it', function () {
        $item = Item::factory()->create(['disclaimer_accepted_at' => null]);
        $this->actingAs($this->volunteer);

        $this->put(route('events.check-in.store', [$this->event, $item]))->assertSessionHasErrors('disclaimer');
        $this->assertDatabaseEmpty('event_item');

        $this->put(route('events.check-in.store', [$this->event, $item]), ['disclaimer' => true])->assertSessionHasNoErrors();
        expect($item->refresh()->disclaimer_accepted_at)->not->toBeNull();
        $this->assertDatabaseCount('event_item', 1);
    });

    it('opens on the day of the event, not before', function () {
        $this->event->items()->attach($item = Item::factory()->create());
        $this->actingAs($this->volunteer);

        $this->travelTo('2026-07-24 23:59');
        $this->put(route('events.check-in.store', [$this->event, $item]))->assertSessionHasErrors('event');
        $this->travelTo('2026-07-25 00:00');
        $this->put(route('events.check-in.store', [$this->event, $item]))->assertSessionHasNoErrors();
    });

    it('can be caught up with afterwards, counted as arriving before the end', function () {
        $this->event->items()->attach($item = Item::factory()->create());

        $this->travelTo('2026-07-27 19:00');
        $this->actingAs($this->volunteer)->put(route('events.check-in.store', [$this->event, $item]))->assertSessionHasNoErrors();

        expect(Booking::query()->sole()->checked_in_at->format('Y-m-d H:i'))->toBe('2026-07-25 13:30');
    });

    it('can be undone until a repair is recorded', function () {
        $this->event->items()->attach($item = Item::factory()->create(), ['checked_in_at' => now(), 'outcome' => ItemStatus::Fixed]);
        $this->actingAs($this->volunteer);

        $this->delete(route('events.check-in.destroy', [$this->event, $item]))->assertSessionHasErrors('event');
        Booking::query()->sole()->update(['outcome' => null]);
        $this->delete(route('events.check-in.destroy', [$this->event, $item]))->assertSessionHasNoErrors();

        expect(Booking::query()->sole()->checked_in_at)->toBeNull();
    });
});

describe('walk-ins', function () {
    it('creates an unverified account, the item and the check-in in one go, and sends an invitation', function () {
        Notification::fake();

        $response = $this->actingAs($this->volunteer)
            ->post(route('events.walk-in.store', $this->event), walkInDetails(['email' => 'Wanda@Example.com']));

        $item = Item::query()->sole();
        $response->assertRedirect(route('events.check-in.index', [$this->event, 'search' => $item->id]));
        expect($item->user)->name->toBe('Wanda Walkin')->email->toBe('wanda@example.com')->email_verified_at->toBeNull()
            ->and($item->user->getAllPermissions())->toBeEmpty()
            ->and($item)->visitor_name->toBeNull()->disclaimer_accepted_at->not->toBeNull()
            ->and(Booking::query()->sole()->checked_in_at)->not->toBeNull()
            ->and(Rsvp::query()->sole()->user_id)->toBe($item->user_id);
        Notification::assertSentToTimes($item->user, AccountInvitation::class, 1);
    });

    it('adds the item to an existing account without changing that account', function () {
        $existing = User::factory()->create(['name' => 'Wanda W', 'email' => 'wanda@example.com']);
        $password = $existing->password;
        Notification::fake();

        $this->actingAs($this->volunteer)->post(route('events.walk-in.store', $this->event), walkInDetails());

        expect(Item::query()->sole()->user_id)->toBe($existing->id)
            ->and($existing->refresh())->name->toBe('Wanda W')->password->toBe($password);
        Notification::assertNothingSent();
    });

    it('keeps just a name for someone without an email address', function () {
        $this->actingAs($this->volunteer)
            ->post(route('events.walk-in.store', $this->event), walkInDetails(['email' => '']))
            ->assertSessionHasNoErrors();

        expect(Item::query()->sole())->user_id->toBeNull()->visitor_name->toBe('Wanda Walkin')
            ->and(User::query()->count())->toBe(1);
        $this->assertDatabaseEmpty('event_user');
    });

    it('adds another item for someone already found', function () {
        $person = User::factory()->create();
        $this->actingAs($this->volunteer);

        $this->get(route('events.walk-in.create', [$this->event, 'person' => $person->id]))
            ->assertInertia(fn (Assert $page) => $page->where('person', $person->only(['id', 'name', 'email'])));
        $this->post(route('events.walk-in.store', $this->event), walkInDetails(['name' => null, 'email' => null, 'person_id' => $person->id]))
            ->assertSessionHasNoErrors();

        expect(Item::query()->sole()->user_id)->toBe($person->id);
    });

    it('needs a name and the disclaimer', function () {
        $this->actingAs($this->volunteer)
            ->post(route('events.walk-in.store', $this->event), walkInDetails(['name' => '', 'disclaimer' => null]))
            ->assertSessionHasErrors(['name', 'disclaimer']);

        $this->assertDatabaseEmpty('items');
    });

    it('leaves nothing behind when check-in is not open yet', function () {
        $this->travelTo('2026-07-20 11:00');

        $this->actingAs($this->volunteer)
            ->post(route('events.walk-in.store', $this->event), walkInDetails())
            ->assertSessionHasErrors('event');

        $this->assertDatabaseEmpty('items');
        $this->assertDatabaseMissing('users', ['email' => 'wanda@example.com']);
    });
});
