<?php

use App\Models\Event;
use App\Models\Item;
use App\Models\Note;
use App\Models\User;
use App\Notifications\RepairUpdate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo('2026-07-25 11:00');
    $this->owner = User::factory()->create(['name' => 'Olive Owner']);
    $this->fixer = User::factory()->fixer()->create(['name' => 'Fred Fixer']);
    $this->item = Item::factory()->for($this->owner)->create(['description' => 'Bush radio']);
    $this->write = fn (User $as, array $input) => $this->actingAs($as)
        ->post(route('items.notes.store', $this->item), $input)->assertSessionHasNoErrors();
    $this->giveTo = function (User $fixer) {
        $event = Event::factory()->create();
        $event->items()->attach($this->item, ['repairer_id' => $fixer->id]);

        return $event;
    };
    $this->run = fn () => $this->artisan('items:send-repair-updates')->assertSuccessful();
});

describe('when emails go', function () {
    beforeEach(fn () => Notification::fake());

    it('tells the owner once the item has been quiet for an hour, in one email', function () {
        ($this->write)($this->fixer, ['note' => 'Opened it up']);
        $this->travel(40)->minutes();
        ($this->write)($this->fixer, ['note' => 'New fuse', 'status' => 'fixed']);

        $this->travel(59)->minutes();
        ($this->run)();
        Notification::assertNothingSent();

        $this->travel(1)->minutes();
        ($this->run)();
        ($this->run)();

        Notification::assertSentToTimes($this->owner, RepairUpdate::class, 1);
        Notification::assertSentTo($this->owner, RepairUpdate::class, fn (RepairUpdate $email) => $email->notes->pluck('note')->all() === ['Opened it up', 'New fuse']);
        Notification::assertNotSentTo($this->fixer, RepairUpdate::class);
    });

    it('sends only what is new the next time', function () {
        ($this->write)($this->fixer, ['note' => 'First']);
        $this->travel(2)->hours();
        ($this->run)();
        ($this->write)($this->fixer, ['note' => 'Second']);
        $this->travel(2)->hours();
        ($this->run)();

        Notification::assertSentToTimes($this->owner, RepairUpdate::class, 2);
        Notification::assertSentTo($this->owner, RepairUpdate::class, fn (RepairUpdate $email) => $email->notes->pluck('note')->all() === ['Second']);
    });

    it('never sends history from before these emails, such as imported notes', function () {
        Note::factory()->for($this->item)->for($this->fixer)->create(['note' => 'From the old site']);
        ($this->run)();
        Notification::assertNothingSent();

        ($this->write)($this->fixer, ['note' => 'New']);
        $this->travel(2)->hours();
        ($this->run)();

        Notification::assertSentTo($this->owner, RepairUpdate::class, fn (RepairUpdate $email) => $email->notes->pluck('note')->all() === ['New']);
    });

    it('tells the fixer who has the item when the owner writes, but not the owner', function () {
        $previous = User::factory()->fixer()->create();
        ($this->giveTo)($previous);
        ($this->giveTo)($this->fixer);

        ($this->write)($this->owner, ['note' => 'The part has arrived']);
        $this->travel(1)->hours();
        ($this->run)();

        Notification::assertSentToTimes($this->fixer, RepairUpdate::class, 1);
        Notification::assertNotSentTo([$this->owner, $previous], RepairUpdate::class);
    });

    it('keeps the two sides apart when both have written', function () {
        ($this->giveTo)($this->fixer);
        ($this->write)($this->fixer, ['note' => 'Needs a belt']);
        ($this->write)($this->owner, ['note' => 'I have ordered one']);
        $this->travel(1)->hours();
        ($this->run)();

        Notification::assertSentTo($this->owner, RepairUpdate::class, fn (RepairUpdate $email) => $email->notes->pluck('note')->all() === ['Needs a belt']);
        Notification::assertSentTo($this->fixer, RepairUpdate::class, fn (RepairUpdate $email) => $email->notes->pluck('note')->all() === ['I have ordered one']);
    });

    it('sends nothing when there is nobody to tell', function (Closure $arrange, string $author) {
        $arrange->call($this);

        ($this->write)($this->{$author}, ['note' => 'Hello']);
        $this->travel(2)->hours();
        ($this->run)();

        Notification::assertNothingSent();
        expect(Note::query()->where('is_email_due', true)->count())->toBe(0);
    })->with([
        'the owner turned them off' => [fn () => $this->owner->forceFill(['wants_repair_updates' => false])->save(), 'fixer'],
        'the owner has not confirmed their address' => [fn () => $this->owner->forceFill(['email_verified_at' => null])->save(), 'fixer'],
        'the owner left only a name' => [fn () => $this->item->forceFill(['user_id' => null, 'visitor_name' => 'Alf'])->save(), 'fixer'],
        'no fixer has it' => [fn () => null, 'owner'],
        'the fixer is no longer a fixer' => [function () {
            ($this->giveTo)($this->fixer);
            $this->fixer->syncRoles([]);
        }, 'owner'],
        'the fixer turned them off' => [function () {
            ($this->giveTo)($this->fixer);
            $this->fixer->forceFill(['wants_repair_updates' => false])->save();
        }, 'owner'],
    ]);

    it('does not email a fixer about a note on their own item', function () {
        $this->item->user()->associate($this->fixer)->save();
        ($this->giveTo)($this->fixer);

        ($this->write)($this->fixer, ['note' => 'Fixed it myself', 'status' => 'fixed']);
        $this->travel(2)->hours();
        ($this->run)();

        Notification::assertNothingSent();
    });

    it('can be sent without waiting', function () {
        ($this->write)($this->fixer, ['note' => 'Done']);

        $this->artisan('items:send-repair-updates --now')->expectsOutputToContain('One item had news')->assertSuccessful();

        Notification::assertSentToTimes($this->owner, RepairUpdate::class, 1);
    });
});

it('says which item, its status, and who wrote what', function () {
    ($this->write)($this->fixer, ['note' => "Needs a [belt](http://evil.example) <b>now</b>\nand a fuse", 'status' => 'awaitingparts']);
    ($this->write)($this->fixer, ['status' => 'fixed']);
    $this->artisan('items:send-repair-updates --now');

    $email = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();

    expect($email->getSubject())->toBe("Item {$this->item->id}: news about your repair")
        ->and($email->getTo()[0]->getAddress())->toBe($this->owner->email)
        ->and($email->getHtmlBody())
        ->toMatch("/<strong[^>]*>item {$this->item->id}<\/strong>, Bush radio/")
        ->toMatch('/Its status is <strong[^>]*>Fixed</')
        ->toMatch('/Fred Fixer<\/strong> marked it as <strong[^>]*>Awaiting parts</')
        ->toMatch('/<br>\s*and a fuse/')
        ->not->toContain('href="http://evil.example')
        ->toContain('&lt;b&gt;now&lt;/b&gt;');
});

it('lets people turn the two kinds of email on and off separately', function () {
    $this->actingAs($this->owner)->put(route('email-choices.update'), ['wants_event_reminders' => '1']);

    expect($this->owner->fresh())->wants_event_reminders->toBeTrue()->wants_repair_updates->toBeFalse();
});
