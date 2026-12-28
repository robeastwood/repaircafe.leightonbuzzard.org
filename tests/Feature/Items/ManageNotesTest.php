<?php

use App\Actions\Items\SendRepairUpdates;
use App\Enums\ItemStatus;
use App\Enums\Permission;
use App\Models\Item;
use App\Models\Note;
use App\Models\User;
use App\Notifications\RepairUpdate;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
    $this->author = User::factory()->fixer()->create();
    $this->item = Item::factory()->status(ItemStatus::Fixed)->create();
    $this->note = Note::factory()->for($this->item)->for($this->author)
        ->create(['note' => 'Rang Olive on 01525 000000', 'status_orig' => ItemStatus::Broken, 'status_new' => ItemStatus::Broken]);
    $this->organiser = User::factory()->withPermissions(Permission::ManageItems, Permission::ViewAnyItem)->create();
    $this->change = fn (string $text) => $this->put(route('items.notes.update', [$this->item, $this->note]), ['note' => $text]);
});

it('lets an organiser change a note, keeping its author and date and emailing nobody', function () {
    $written = $this->note->created_at;
    $this->travel(3)->days();

    $this->actingAs($this->organiser);
    ($this->change)('Rang the owner')->assertSessionHasNoErrors();
    app(SendRepairUpdates::class)->handle($this->item);

    expect($this->note->fresh())->note->toBe('Rang the owner')->user_id->toBe($this->author->id)->created_at->toEqual($written);
    Notification::assertNothingSent();
});

it('deletes a note for good, leaving the item\'s status alone', function () {
    $this->actingAs($this->organiser)->delete(route('items.notes.destroy', [$this->item, $this->note]))->assertSessionHasNoErrors();

    $this->assertModelMissing($this->note);
    expect($this->item->fresh()->status)->toBe(ItemStatus::Fixed);
});

it('needs some words, unless the note also changed the status', function () {
    $this->actingAs($this->organiser);

    ($this->change)('')->assertSessionHasErrors('note');
    $this->note->forceFill(['status_new' => ItemStatus::Fixed])->save();
    ($this->change)('')->assertSessionHasNoErrors();

    expect($this->note->fresh()->note)->toBe('');
});

it('is not for authors, volunteers or owners', function (Closure $person) {
    $this->actingAs($person->call($this));

    ($this->change)('Changed')->assertForbidden();
    $this->delete(route('items.notes.destroy', [$this->item, $this->note]))->assertForbidden();
    $this->get(route('items.show', $this->item))->assertInertia(fn (Assert $page) => $page->where('can.manageNotes', false));

    expect($this->note->fresh()->note)->toBe('Rang Olive on 01525 000000');
})->with([
    'its author' => [fn () => $this->author],
    'a volunteer' => [fn () => User::factory()->volunteer()->create()],
    'the owner' => [fn () => $this->item->user],
]);

it('does not find a note through another item', function () {
    $this->actingAs($this->organiser)
        ->delete(route('items.notes.destroy', [Item::factory()->create(), $this->note]))
        ->assertNotFound();

    $this->assertModelExists($this->note);
});

it('drops a queued email once every note in it is deleted', function () {
    $email = serialize(new RepairUpdate($this->item, $this->item->notes()->get()));
    expect(unserialize($email)->shouldSend($this->item->user))->toBeTrue();

    $this->note->delete();

    expect(unserialize($email)->shouldSend($this->item->user))->toBeFalse();
});

describe('the name of a visitor without an account', function () {
    beforeEach(function () {
        $this->walkIn = Item::factory()->withoutOwner()->create(['visitor_name' => 'Alf Anon']);
        $this->save = fn (Item $item, array $extra) => $this->put(route('items.update', $item), [
            'category_id' => $item->category_id, 'description' => 'Lamp', 'issue' => 'Dim', 'powered' => 'mains', ...$extra,
        ]);
    });

    it('can be corrected or cleared by an organiser', function () {
        $this->actingAs($this->organiser);
        $this->get(route('items.edit', $this->walkIn))
            ->assertInertia(fn (Assert $page) => $page->where('canEditVisitorName', true)->where('visitorName', 'Alf Anon'));

        ($this->save)($this->walkIn, ['visitor_name' => 'Alfred Anon'])->assertSessionHasNoErrors();
        expect($this->walkIn->fresh()->visitor_name)->toBe('Alfred Anon');
        ($this->save)($this->walkIn, ['visitor_name' => ''])->assertSessionHasNoErrors();
        expect($this->walkIn->fresh()->visitor_name)->toBeNull();
    });

    it('is not cleared by accident', function () {
        $this->actingAs($this->organiser);

        ($this->save)($this->walkIn, [])->assertSessionHasErrors('visitor_name');

        expect($this->walkIn->fresh()->visitor_name)->toBe('Alf Anon');
    });

    it('is ignored on an item that belongs to an account', function (Closure $person) {
        $this->actingAs($person->call($this));

        ($this->save)($this->item, ['visitor_name' => 'Somebody Else'])->assertSessionHasNoErrors();
        ($this->save)($this->item, [])->assertSessionHasNoErrors();

        expect($this->item->fresh())->description->toBe('Lamp')->visitor_name->toBeNull();
        $this->get(route('items.edit', $this->item))->assertInertia(fn (Assert $page) => $page->where('canEditVisitorName', false));
    })->with([
        'edited by its owner' => [fn () => $this->item->user],
        'edited by an organiser' => [fn () => $this->organiser],
    ]);
});
