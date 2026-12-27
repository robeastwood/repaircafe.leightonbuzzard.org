<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\RoleApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoleApplication>
 */
class RoleApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role_id' => Role::factory(),
            'message' => fake()->sentence(),
        ];
    }
}
