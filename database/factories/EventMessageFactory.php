<?php

namespace Database\Factories;

use App\Enums\MessageAudience;
use App\Models\Event;
use App\Models\EventMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventMessage>
 */
class EventMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'audience' => MessageAudience::Everyone,
            'subject' => fake()->sentence(),
            'body' => fake()->paragraph(),
            'recipients_count' => 1,
        ];
    }
}
