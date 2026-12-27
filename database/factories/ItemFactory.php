<?php

namespace Database\Factories;

use App\Enums\ItemStatus;
use App\Enums\PowerSource;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'status' => ItemStatus::Broken,
            'powered' => fake()->randomElement(PowerSource::cases()),
            'description' => fake()->words(3, true),
            'issue' => fake()->paragraph(),
            'disclaimer_accepted_at' => now(),
        ];
    }

    /**
     * Brought in by someone without an account.
     */
    public function withoutOwner(): static
    {
        return $this->state(['user_id' => null]);
    }

    public function status(ItemStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
