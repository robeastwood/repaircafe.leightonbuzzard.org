<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
            'cf-turnstile-response' => 'token',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_bots_and_people_who_do_not_accept_the_policies_cannot_register()
    {
        Http::fakeSequence('challenges.cloudflare.com/*')->push(['success' => false])->push(['success' => true]);
        $details = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'cf-turnstile-response' => 'token',
        ];

        $this->post(route('register.store'), [...$details, 'terms' => '1'])->assertSessionHasErrors('cf-turnstile-response');
        $this->post(route('register.store'), $details)->assertSessionHasErrors('terms');

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }
}
