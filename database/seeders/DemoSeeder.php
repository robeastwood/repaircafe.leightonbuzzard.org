<?php

namespace Database\Seeders;

use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Item;
use App\Models\Note;
use App\Models\Role;
use App\Models\RoleApplication;
use App\Models\Skill;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

/**
 * Invented people, events and items for local development. All passwords are "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create(['name' => 'Ada Admin', 'email' => 'admin@example.com']);
        $fixer = User::factory()->fixer()->create(['name' => 'Fred Fixer', 'email' => 'fixer@example.com']);
        $volunteer = User::factory()->volunteer()->create(['name' => 'Vera Volunteer', 'email' => 'volunteer@example.com']);
        $guest = User::factory()->create(['name' => 'Gus Guest', 'email' => 'guest@example.com']);

        $fixer->skills()->attach(Skill::query()->inRandomOrder()->limit(3)->pluck('id'));

        $guests = User::factory()->count(10)->create()->push($guest);
        $venues = Venue::query()->get();
        $categories = Category::query()->get();

        $applicant = $guests->firstOrFail();
        RoleApplication::factory()
            ->for($applicant)
            ->for(Role::query()->where('name', Role::FIXER)->sole())
            ->create(['message' => 'I repair clocks and would like to help.']);

        $past = Event::factory()->past()->count(3)->recycle($venues)->create();
        $upcoming = Event::factory()->count(3)->recycle($venues)->create();

        // One that is on now, for trying out check-in and repairs.
        $today = Event::factory()->recycle($venues)->create([
            'starts_at' => today()->setTime(0, 30),
            'ends_at' => today()->setTime(23, 30),
        ]);

        foreach ($past->concat($upcoming)->push($today) as $event) {
            $event->attendees()->attach($fixer, ['attendance' => Attendance::Fixing]);
            $event->attendees()->attach($volunteer, ['attendance' => Attendance::Helping]);

            foreach ($guests->random(5) as $visitor) {
                $event->attendees()->attach($visitor, ['attendance' => Attendance::Visiting]);
                $item = Item::factory()->for($visitor)->recycle($categories)->create();

                if (! $event->hasFinished()) {
                    $event->items()->attach($item);

                    continue;
                }

                $outcome = fake()->randomElement(ItemStatus::cases());
                $event->items()->attach($item, [
                    'checked_in_at' => $event->starts_at->addMinutes(fake()->numberBetween(0, 90)),
                    'outcome' => $outcome,
                ]);
                $item->forceFill(['status' => $outcome])->save();

                Note::factory()->for($item)->for($fixer)->create([
                    'status_new' => $outcome,
                    'created_at' => $event->ends_at,
                ]);
            }
        }
    }
}
