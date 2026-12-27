<?php

use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Enums\Permission;
use App\Models\Category;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use App\Models\Venue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-07-31 12:00');
    $this->actingAs(User::factory()->withPermissions(Permission::ViewReports)->create());
    $this->event = fn (string $date) => Event::factory()
        ->for(Venue::factory()->create(['name' => "Hall $date"]))
        ->create(['starts_at' => "$date 10:30", 'ends_at' => "$date 13:30"]);
    $this->bring = fn (Event $event, ?ItemStatus $outcome, bool $arrived = true, array $extra = []) => $event->items()->attach(
        Item::factory()->create($extra),
        ['checked_in_at' => $arrived ? $event->starts_at : null, 'outcome' => $outcome],
    );
});

it('counts what happened to the items', function () {
    $event = ($this->event)('2026-07-25');
    foreach ([ItemStatus::Fixed, ItemStatus::Fixed, ItemStatus::Unfixable, ItemStatus::AwaitingParts, ItemStatus::Assessed, ItemStatus::Broken, null] as $outcome) {
        ($this->bring)($event, $outcome);
    }
    ($this->bring)($event, null, arrived: false);

    $this->get(route('admin.reports.show'))->assertInertia(fn (Assert $page) => $page
        ->where('totals.booked', 8)
        ->where('totals.checked_in', 7)
        ->where('totals.no_shows', 1)
        ->where('totals.fixed', 2)
        ->where('totals.unfixable', 1)
        ->where('totals.awaiting_parts', 1)
        ->where('totals.unfinished', 2)
        ->where('totals.not_recorded', 1)
        // Two of the six with a known outcome.
        ->where('totals.repair_rate', 33)
        ->where('events.0.fixed', 2));
});

it('covers finished events in the period, both dates included, and no others', function () {
    $inside = [($this->event)('2026-06-01'), ($this->event)('2026-06-30')];
    ($this->event)('2026-05-31');
    ($this->event)('2026-07-01');
    ($this->event)('2026-06-15')->delete();

    $this->get(route('admin.reports.show', ['from' => '2026-06-01', 'to' => '2026-06-30']))->assertInertia(fn (Assert $page) => $page
        ->where('events', fn ($events) => $events->pluck('id')->all() === [$inside[0]->id, $inside[1]->id])
        ->where('totals.events', 2));

    ($this->event)('2026-08-29');
    $this->get(route('admin.reports.show', ['from' => '2026-08-01', 'to' => '2026-08-31']))
        ->assertInertia(fn (Assert $page) => $page->has('events', 0)->where('totals.repair_rate', null));
});

it('shows the past year unless asked otherwise', function () {
    $this->get(route('admin.reports.show'))
        ->assertInertia(fn (Assert $page) => $page->where('from', '2025-08-01')->where('to', '2026-07-31'));
    $this->get(route('admin.reports.show', ['from' => '2026-07-01', 'to' => '2026-06-01']))->assertSessionHasErrors('to');
});

it('breaks items down by type', function () {
    $event = ($this->event)('2026-07-25');
    $lamps = Category::factory()->create(['name' => 'Lamps']);
    $toys = Category::factory()->create(['name' => 'Toys']);
    ($this->bring)($event, ItemStatus::Fixed, extra: ['category_id' => $toys->id]);
    ($this->bring)($event, ItemStatus::Unfixable, extra: ['category_id' => $toys->id]);
    ($this->bring)($event, ItemStatus::Fixed, extra: ['category_id' => $lamps->id]);

    $this->get(route('admin.reports.show'))->assertInertia(fn (Assert $page) => $page
        ->where('categories.0.name', 'Toys')->where('categories.0.repair_rate', 50)
        ->where('categories.1.name', 'Lamps')->where('categories.1.repair_rate', 100));
});

it('credits volunteers, but not visitors', function () {
    [$first, $second] = [($this->event)('2026-06-27'), ($this->event)('2026-07-25')];
    $fixer = User::factory()->create(['name' => 'Fred']);
    $first->attendees()->attach($fixer, ['attendance' => Attendance::Fixing]);
    $second->attendees()->attach($fixer, ['attendance' => Attendance::Helping]);
    $second->attendees()->attach(User::factory()->create(), ['attendance' => Attendance::Visiting]);
    ($this->bring)($first, ItemStatus::Fixed);
    $first->bookings()->update(['repairer_id' => $fixer->id]);

    $this->get(route('admin.reports.show'))->assertInertia(fn (Assert $page) => $page
        ->has('volunteers', 1)
        ->where('volunteers.0', ['id' => $fixer->id, 'name' => 'Fred', 'events' => 2, 'fixing' => 1, 'items' => 1])
        ->where('totals.visitors', 1)->where('totals.fixers', 1)->where('totals.helpers', 1));
});

it('downloads a spreadsheet without names, or formulas in the venue', function () {
    $event = ($this->event)('2026-07-25');
    $event->venue->update(['name' => '=HYPERLINK("http://example.com")']);
    ($this->bring)($event, ItemStatus::Fixed);
    $event->attendees()->attach(User::factory()->create(['name' => 'Private Person']), ['attendance' => Attendance::Fixing]);

    $response = $this->get(route('admin.reports.download', ['from' => '2026-07-01', 'to' => '2026-07-31']))
        ->assertOk()
        ->assertDownload('repair-cafe-2026-07-01-to-2026-07-31.csv');
    $rows = array_map(fn (string $line) => str_getcsv($line, escape: ''), explode("\n", trim($response->streamedContent(), "\u{FEFF}\n")));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('2026-07-25')
        ->and($rows[1][1])->toStartWith("'=")
        ->and(array_combine($rows[0], $rows[1]))->toMatchArray(['Items checked in' => '1', 'Fixed' => '1', 'Repair rate (%)' => '100', 'Fixers signed up' => '1'])
        ->and($response->streamedContent())->not->toContain('Private Person');
});
