<?php

use App\Enums\Attendance;
use App\Enums\MessageAudience;
use App\Models\Event;
use App\Models\EventMessage;
use App\Models\Item;
use App\Models\Role;
use App\Models\RoleApplication;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\AccountInvitation;
use App\Notifications\ApplicationReceived;
use App\Notifications\ApplicationReviewed;
use App\Notifications\EventAnnouncement;
use App\Notifications\EventCancelled;
use App\Notifications\EventChanged;
use App\Notifications\EventReminder;
use App\Notifications\ItemBooked;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->travelTo('2026-07-24 10:00');
    $this->event = Event::factory()->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);
    $this->admin = User::factory()->admin()->create();
    $this->join = function (Attendance $attendance = Attendance::Visiting, array $attributes = [], ?Event $event = null) {
        $user = User::factory()->create($attributes);
        ($event ?? $this->event)->attendees()->attach($user, ['attendance' => $attendance]);

        return $user;
    };
});

describe('bookings', function () {
    it('confirms a booking once', function () {
        $item = Item::factory()->create();

        foreach (range(1, 2) as $attempt) {
            $this->actingAs($item->user)->post(route('items.bookings.store', $item), ['event_id' => $this->event->id]);
        }

        Notification::assertSentToTimes($item->user, ItemBooked::class, 1);
    });

    it('says nothing when a volunteer checks something in', function () {
        $this->travelTo('2026-07-25 11:00');
        $item = Item::factory()->create();

        $this->actingAs(User::factory()->volunteer()->create())->put(route('events.check-in.store', [$this->event, $item]));

        Notification::assertNothingSent();
    });
});

describe('reminders', function () {
    it('reminds everyone coming tomorrow, once', function () {
        $visitor = ($this->join)();
        $fixer = ($this->join)(Attendance::Fixing);
        $later = Event::factory()->create(['starts_at' => '2026-07-26 10:30', 'ends_at' => '2026-07-26 13:30']);
        $notYet = ($this->join)(event: $later);

        $this->artisan('events:send-reminders')->assertSuccessful();
        $this->travel(1)->hours();
        $this->artisan('events:send-reminders')->assertSuccessful();

        Notification::assertSentToTimes($visitor, EventReminder::class, 1);
        Notification::assertSentToTimes($fixer, EventReminder::class, 1);
        Notification::assertNotSentTo($notYet, EventReminder::class);
    });

    it('leaves out people who turned reminders off or have not confirmed their address', function () {
        ($this->join)(attributes: ['wants_event_reminders' => false]);
        ($this->join)(attributes: ['email_verified_at' => null]);

        $this->artisan('events:send-reminders');

        Notification::assertNothingSent();
    });

    it('does not remind about a cancelled event', function () {
        ($this->join)();
        $this->event->delete();

        $this->artisan('events:send-reminders');

        Notification::assertNothingSent();
    });

    it('drops a reminder still in the queue when plans change', function (Closure $change) {
        $user = ($this->join)();
        expect((new EventReminder($this->event))->shouldSend($user))->toBeTrue();

        $change($this->event, $user);

        expect((new EventReminder($this->event->fresh() ?? $this->event))->shouldSend($user))->toBeFalse();
    })->with([
        'the event is cancelled' => [fn (Event $event) => $event->delete()],
        'they cannot come' => [fn (Event $event, User $user) => $event->attendees()->detach($user)],
        'it is over' => [fn () => test()->travelTo('2026-07-25 14:00')],
    ]);

    it('reminds again if the event is moved', function () {
        $user = ($this->join)();
        $this->artisan('events:send-reminders');

        $this->actingAs($this->admin)->put(route('events.update', $this->event), [
            'venue_id' => $this->event->venue_id, 'date' => '2026-08-01', 'start_time' => '10:30', 'end_time' => '13:30',
        ])->assertSessionHasNoErrors();
        $this->travelTo('2026-07-31 09:00');
        $this->artisan('events:send-reminders');

        Notification::assertSentToTimes($user, EventReminder::class, 2);
    });

    it('can be turned off and on in settings', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('email-choices.update'))->assertSessionHasNoErrors();
        expect($user->fresh()->wants_event_reminders)->toBeFalse();
        $this->put(route('email-choices.update'), ['wants_event_reminders' => '1']);
        expect($user->fresh()->wants_event_reminders)->toBeTrue();
    });
});

describe('changes to an event', function () {
    beforeEach(function () {
        $this->user = ($this->join)();
        $this->edit = fn (array $changes) => $this->actingAs($this->admin)->put(route('events.update', $this->event), [
            'venue_id' => $this->event->venue_id, 'date' => '2026-07-25', 'start_time' => '10:30', 'end_time' => '13:30', 'tell_people' => '1', ...$changes,
        ])->assertSessionHasNoErrors();
    });

    it('tells people about a new date, time or venue', function (Closure $changes) {
        ($this->edit)($changes());

        Notification::assertSentToTimes($this->user, EventChanged::class, 1);
    })->with([
        'date' => [fn () => ['date' => '2026-07-26']],
        'time' => [fn () => ['end_time' => '14:00']],
        'venue' => [fn () => ['venue_id' => Venue::factory()->create()->id]],
    ]);

    it('says nothing if nothing changed, or the organiser chose not to', function () {
        ($this->edit)([]);
        ($this->edit)(['end_time' => '14:00', 'tell_people' => null]);

        Notification::assertNothingSent();
    });

    it('tells people when it is cancelled, but not if it is already over', function () {
        $past = Event::factory()->past()->create();
        $before = ($this->join)(event: $past);
        $this->actingAs($this->admin);

        $this->delete(route('events.destroy', $this->event));
        $this->delete(route('events.destroy', $past));

        Notification::assertSentTo($this->user, EventCancelled::class);
        Notification::assertNotSentTo($before, EventCancelled::class);
    });

    it('can still be read from the queue once the event is gone', function () {
        $this->event->delete();

        $restored = unserialize(serialize(new EventCancelled($this->event)));

        expect($restored->event->id)->toBe($this->event->id);
    });
});

describe('messages from organisers', function () {
    beforeEach(function () {
        $this->visitor = ($this->join)();
        $this->helper = ($this->join)(Attendance::Helping);
        $this->fixer = ($this->join)(Attendance::Fixing);
        $this->unconfirmed = ($this->join)(attributes: ['email_verified_at' => null]);
        $this->stranger = User::factory()->create();
        $this->message = fn (string $audience) => $this->post(route('events.messages.store', $this->event), [
            'audience' => $audience, 'subject' => 'Parking', 'body' => 'Use the side road',
        ]);
    });

    it('goes to the chosen people and is kept', function (string $audience, array $expected) {
        $this->actingAs($this->admin);
        ($this->message)($audience)->assertSessionHasNoErrors();

        foreach (['visitor', 'helper', 'fixer', 'unconfirmed', 'stranger'] as $person) {
            in_array($person, $expected)
                ? Notification::assertSentToTimes($this->{$person}, EventAnnouncement::class, 1)
                : Notification::assertNotSentTo($this->{$person}, EventAnnouncement::class);
        }
        expect(EventMessage::query()->sole())
            ->user_id->toBe($this->admin->id)
            ->audience->toBe(MessageAudience::from($audience))
            ->recipients_count->toBe(count($expected));
        $this->get(route('events.messages.index', $this->event))->assertOk();
    })->with([
        ['everyone', ['visitor', 'helper', 'fixer']],
        ['visitors', ['visitor']],
        ['team', ['helper', 'fixer']],
    ]);

    it('is only for people who may email attendees', function () {
        $this->actingAs(User::factory()->volunteer()->create());

        $this->get(route('events.messages.index', $this->event))->assertForbidden();
        ($this->message)('everyone')->assertForbidden();

        Notification::assertNothingSent();
    });

    it('is refused when there is nobody to send it to', function () {
        $this->event->attendees()->detach();
        $this->actingAs($this->admin);

        ($this->message)('everyone')->assertSessionHasErrors('audience');
        $this->assertDatabaseEmpty('event_messages');
    });
});

describe('offers to help', function () {
    it('tells the people who can review them', function () {
        $user = User::factory()->create();
        $volunteer = User::factory()->volunteer()->create();

        $this->actingAs($user)->post(route('volunteering.apply'), ['role_id' => Role::query()->where('name', Role::FIXER)->sole()->id]);

        Notification::assertSentTo($this->admin, ApplicationReceived::class);
        Notification::assertNotSentTo([$user, $volunteer], ApplicationReceived::class);
    });

    it('tells the person the answer', function () {
        $application = RoleApplication::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.applications.review'), ['decision' => 'approved', 'applications' => [$application->id]]);

        Notification::assertSentTo($application->user, ApplicationReviewed::class);
    });
});

it('sends an invitation again on request, to people who have not confirmed only', function () {
    $waiting = User::factory()->unverified()->create();
    $this->actingAs($this->admin);

    $this->post(route('admin.users.invite', $waiting))->assertSessionHasNoErrors();
    Notification::assertSentTo($waiting, AccountInvitation::class);
    $this->post(route('admin.users.invite', User::factory()->create()))->assertNotFound();
    $this->actingAs($waiting->fresh())->post(route('admin.users.invite', $waiting))->assertRedirect();
});
