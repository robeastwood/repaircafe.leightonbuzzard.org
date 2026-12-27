<?php

namespace Database\Factories;

use App\Enums\PowerSource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'powered' => fake()->randomElement(PowerSource::cases()),
        ];
    }
}
