<?php

use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->unverified()->create(['email' => 'wanda@example.com']);
    $this->url = AccountInvitation::url($this->user);
    $this->choice = ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password', 'terms' => '1'];
});

it('lets the visitor choose a password, confirms their address and logs them in', function () {
    $this->get($this->url)->assertInertia(fn (Assert $page) => $page
        ->component('auth/ClaimAccount')->where('email', 'wanda@example.com')->where('url', $this->url));

    $this->post($this->url, $this->choice)->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($this->user);
    expect($this->user->fresh())->email_verified_at->not->toBeNull()
        ->and(Hash::check('a-new-password', $this->user->fresh()->password))->toBeTrue();
    $this->get(route('dashboard'))->assertOk();
});

it('works only once', function () {
    $this->user->markEmailAsVerified();
    $password = $this->user->password;

    $this->get($this->url)->assertRedirect(route('login'));
    $this->post($this->url, $this->choice)->assertForbidden();

    expect($this->user->fresh()->password)->toBe($password);
    $this->assertGuest();
});

it('refuses a link that is altered, out of date or for an old address', function (Closure $spoil) {
    $url = $spoil->call($this);

    $this->get($url)->assertForbidden();
    $this->post($url, $this->choice)->assertForbidden();
    $this->assertGuest();
})->with([
    'another person' => [function () {
        $other = User::factory()->unverified()->create();

        return str_replace("/welcome/{$this->user->id}/", "/welcome/{$other->id}/", $this->url);
    }],
    'too old' => [function () {
        $this->travel(31)->days();

        return $this->url;
    }],
    'the address was corrected' => [function () {
        $this->user->forceFill(['email' => 'right@example.com'])->save();

        return $this->url;
    }],
]);

it('needs a confirmed password and the policies', function () {
    $this->post($this->url, ['password' => 'one', 'password_confirmation' => 'two'])->assertSessionHasErrors(['password', 'terms']);

    expect($this->user->fresh()->email_verified_at)->toBeNull();
});

it('also confirms the address when a password is reset by email', function () {
    $this->post(route('password.update'), [
        'token' => Password::createToken($this->user),
        'email' => $this->user->email,
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertSessionHasNoErrors();

    expect($this->user->fresh()->email_verified_at)->not->toBeNull();
});
