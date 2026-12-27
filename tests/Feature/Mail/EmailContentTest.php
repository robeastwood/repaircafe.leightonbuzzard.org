<?php

use App\Enums\Attendance;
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
use App\Notifications\EmailNotification;
use App\Notifications\EventAnnouncement;
use App\Notifications\EventCancelled;
use App\Notifications\EventChanged;
use App\Notifications\EventReminder;
use App\Notifications\ItemBooked;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

// Things people could type into a name, a description or a message.
const AWKWARD = 'Tom & Jo\'s [free money](http://evil.example) <b>*bold*</b> #1';

/**
 * Send for real through the array mailer, and return both versions.
 *
 * @return array{html: string, text: string, subject: string}
 */
function sendAndRead(User $user, EmailNotification $notification): array
{
    $user->notify($notification);
    $email = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();

    return ['html' => $email->getHtmlBody(), 'text' => $email->getTextBody(), 'subject' => $email->getSubject()];
}

beforeEach(function () {
    $this->travelTo('2026-07-24 10:00');
    $this->user = User::factory()->create(['name' => 'Gus O\'Guest']);
    $this->event = Event::factory()->for(Venue::factory()->create(['name' => 'Hall & Garden']))
        ->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);
    $this->item = Item::factory()->for($this->user)->create(['description' => AWKWARD]);
});

it('never turns what people type into links or formatting', function (Closure $notification) {
    $email = sendAndRead($this->user, $notification->call($this));

    expect($email['html'])
        ->toContain('Gus O')
        ->not->toContain('href="http://evil.example')
        ->not->toContain('<b>')
        ->not->toContain('<em>bold')
        ->and(html_entity_decode(strip_tags($email['html']), ENT_QUOTES))->toContain(AWKWARD)
        ->and($email['text'])->toContain(AWKWARD);
})->with([
    'booking' => [fn () => new ItemBooked($this->item, $this->event)],
    'reminder' => [function () {
        $this->event->book($this->item);

        return new EventReminder($this->event);
    }],
    'announcement' => [fn () => new EventAnnouncement(EventMessage::factory()->for($this->event)->create(['body' => "First\n\n".AWKWARD]))],
    'application' => [fn () => new ApplicationReceived(RoleApplication::factory()->for(User::factory()->state(['name' => AWKWARD]))->create())],
]);

it('says when and where, in UK time', function (Closure $notification) {
    $email = sendAndRead($this->user, $notification->call($this));

    expect($email['text'])->toContain('Saturday 25 July 2026')->toContain('10:30 to 13:30 at Hall & Garden');
})->with([
    'booking' => [fn () => new ItemBooked($this->item, $this->event)],
    'changed' => [fn () => new EventChanged($this->event, 'Friday 24 July 2026')],
    'cancelled' => [fn () => new EventCancelled($this->event)],
    'reminder' => [function () {
        $this->event->attendees()->attach($this->user, ['attendance' => Attendance::Visiting]);

        return new EventReminder($this->event);
    }],
]);

it('gives the item number', function () {
    $this->event->book($this->item);

    expect(sendAndRead($this->user, new ItemBooked($this->item, $this->event)))
        ->subject->toBe("Item {$this->item->id} is booked in for Saturday 25 July 2026")
        ->html->toMatch("/Your item number is <strong[^>]*>{$this->item->id}<\\/strong>/")
        ->and(sendAndRead($this->user, new EventReminder($this->event))['html'])->toMatch("/<strong[^>]*>Item {$this->item->id}<\\/strong>/");
});

it('tells the team what they are down for', function (Attendance $attendance, string $expected) {
    $this->event->attendees()->attach($this->user, ['attendance' => $attendance]);
    $this->event->items()->attach(Item::factory()->count(2)->create());

    expect(sendAndRead($this->user, new EventReminder($this->event))['text'])->toContain($expected);
})->with([
    [Attendance::Fixing, 'You are down to fix. 2 items are booked in so far.'],
    [Attendance::Helping, 'You are down to help. 2 items are booked in so far.'],
]);

it('keeps the paragraphs and line breaks of a message', function () {
    $message = EventMessage::factory()->for($this->event)->create(['subject' => 'Parking & tea', 'body' => "One\nTwo\n\nThree"]);

    $email = sendAndRead($this->user, new EventAnnouncement($message));

    expect($email['subject'])->toBe('Parking & tea')
        ->and($email['html'])->toMatch('/<p[^>]*>One<br>\s*Two<\/p>\s*<p[^>]*>Three<\/p>/')
        ->and($email['text'])->toMatch('/One\s+Two\s+Three/');
});

it('lets approved and declined helpers know', function (string $status, string $expected) {
    $application = RoleApplication::factory()->for($this->user)->for(Role::query()->where('name', Role::FIXER)->sole())->create();
    $application->forceFill(['status' => $status])->save();

    expect(sendAndRead($this->user, new ApplicationReviewed($application))['text'])->toContain($expected);
})->with([
    ['approved', 'You now have this role: Fixer.'],
    ['declined', 'We aren’t able to take you up on it at the moment.'],
]);

it('replies to the group, not to the website', function () {
    config(['mail.contact_address' => 'group@example.com']);

    expect((new EventCancelled($this->event))->toMail($this->user)->replyTo)->toBe([['group@example.com', null]]);
});

it('sends only the invitation to an address nobody has confirmed', function () {
    $unverified = User::factory()->unverified()->create();

    expect((new EventCancelled($this->event))->via($unverified))->toBe([])
        ->and((new AccountInvitation)->via($unverified))->toBe(['mail'])
        ->and((new AccountInvitation)->via($this->user))->toBe([]);
});

it('waits for the database before sending, and sends nothing if saving fails', function () {
    $sent = fn () => Mail::mailer()->getSymfonyTransport()->messages()->count();

    try {
        DB::transaction(function () {
            $this->user->notify(new EventCancelled($this->event));

            throw new RuntimeException('Saving failed');
        });
    } catch (RuntimeException) {
    }
    expect($sent())->toBe(0);

    DB::transaction(fn () => $this->user->notify(new EventCancelled($this->event)));
    expect($sent())->toBe(1);
});
