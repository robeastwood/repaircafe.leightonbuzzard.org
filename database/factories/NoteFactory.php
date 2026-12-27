<?php

namespace Database\Factories;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'user_id' => User::factory(),
            'status_orig' => ItemStatus::Broken,
            'status_new' => ItemStatus::Assessed,
            'note' => fake()->sentence(),
        ];
    }
}
