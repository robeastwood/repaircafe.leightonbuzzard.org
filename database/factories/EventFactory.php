<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        return $this->on(Date::now()->addDays(fake()->numberBetween(7, 90))->toDateString());
    }

    public function past(): static
    {
        return $this->state(fn () => $this->on(Date::now()->subDays(fake()->numberBetween(7, 400))->toDateString()));
    }

    /**
     * Events run from 10:30 to 13:30, as the real ones do.
     *
     * @return array<string, mixed>
     */
    private function on(string $date): array
    {
        return [
            'venue_id' => Venue::factory(),
            'starts_at' => Date::parse($date.' 10:30'),
            'ends_at' => Date::parse($date.' 13:30'),
        ];
    }
}
