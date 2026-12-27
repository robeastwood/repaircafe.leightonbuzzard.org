<?php

use App\Models\User;

it('stops the only admin deleting their own account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('password');

    $this->assertModelExists($admin);
});

it('shares the signed-in person\'s permissions with the front end without exposing their roles', function () {
    $this->actingAs(User::factory()->fixer()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('auth.permissions', 4)
            ->missing('auth.user.roles')
            ->missing('auth.user.password'));
});
