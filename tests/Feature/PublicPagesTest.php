<?php

use App\Enums\Attendance;
use App\Enums\PolicyPage;
use App\Models\Event;
use App\Models\Item;
use App\Models\Note;
use App\Models\Skill;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the next event and its skills on the home page', function () {
    $this->travelTo('2026-07-01 12:00');
    Event::factory()->create(['starts_at' => '2026-08-29 10:30', 'ends_at' => '2026-08-29 13:30']);
    $next = Event::factory()->create(['starts_at' => '2026-07-25 10:30', 'ends_at' => '2026-07-25 13:30']);
    $fixer = User::factory()->fixer()->create();
    $fixer->skills()->attach(Skill::factory()->create(['name' => 'Clocks']));
    $next->attendees()->attach($fixer, ['attendance' => Attendance::Fixing]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('nextEvent.id', $next->id)
            ->where('nextEvent.fixers_count', 1)
            ->where('skills', ['Clocks']));
});

it('renders the home page when no event is planned', function () {
    Event::factory()->past()->create();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('nextEvent', null));
});

it('lets anyone see upcoming events without names', function () {
    $event = Event::factory()->create();
    Event::factory()->past()->create();
    $event->attendees()->attach(User::factory()->fixer()->create(['name' => 'Private Person']), ['attendance' => Attendance::Fixing]);
    $event->items()->attach(Item::factory()->create(['description' => 'Private lamp']));

    $this->get(route('events.index'))
        ->assertInertia(fn (Assert $page) => $page->has('events', 1)->where('events.0.items_count', 1));
    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('team', null)->has('myItems', 0))
        ->assertDontSee('Private Person')
        ->assertDontSee('Private lamp');
});

it('returns 404 for a deleted event', function () {
    $event = Event::factory()->create();
    $event->delete();

    $this->get(route('events.show', $event))->assertNotFound();
});

it('serves every policy at its original address', function (PolicyPage $policy) {
    $this->get('/'.$policy->value)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('policies/Show')
            ->where('title', $policy->title())
            ->where('html', fn (string $html) => str_contains($html, '<h1>')));
})->with(PolicyPage::cases());

it('redirects the old profile address', function () {
    $this->get('/user/profile')->assertRedirect('/settings/profile');
});

it('sends the old, empty terms page to the policies', function () {
    $this->get('/terms-of-service')->assertRedirect('/policies');
    $this->get('/policies')->assertDontSee('Terms of service');
});

// Each of these is something the privacy policy tells people.
it('deletes what the privacy policy says it does, and keeps repairs without a name', function () {
    $user = User::factory()->fixer()->create();
    $user->skills()->attach(Skill::factory()->create());
    $item = Item::factory()->for($user)->create();
    $event = Event::factory()->create();
    $event->book($item);
    $note = Note::factory()->for($item)->for($user)->create();

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    $this->assertModelMissing($user);
    foreach (['event_user', 'skill_user', 'model_has_roles'] as $table) {
        $this->assertDatabaseEmpty($table);
    }
    expect($item->fresh())->user_id->toBeNull()->ownerName()->toBeNull()
        ->and($note->fresh()->user_id)->toBeNull()
        ->and($event->bookings()->count())->toBe(1);
});
