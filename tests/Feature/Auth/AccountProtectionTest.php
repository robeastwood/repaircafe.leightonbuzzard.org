<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Notifications\EmailAddressChanged;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    Notification::fake();
    // Somebody has registered with an address that belongs to someone else.
    $this->squatted = User::factory()->unverified()->withTwoFactor()->create(['email' => 'victim@example.com']);
    $this->squatted->passkeys()->forceCreate([
        'user_id' => $this->squatted->id, 'name' => 'Attacker', 'credential_id' => 'abc', 'credential' => ['x' => 1],
    ]);
    $this->expectLockedOut = function () {
        expect($this->squatted->passkeys()->count())->toBe(0)
            ->and($this->squatted->fresh())
            ->two_factor_secret->toBeNull()
            ->two_factor_confirmed_at->toBeNull()
            ->remember_token->not->toBe($this->squatted->remember_token)
            ->and(Hash::check('password', $this->squatted->fresh()->password))->toBeFalse();
    };
});

it('locks out whoever registered an address when its owner resets the password', function () {
    $this->post(route('password.update'), [
        'token' => Password::createToken($this->squatted), 'email' => 'victim@example.com',
        'password' => 'the-owners-own', 'password_confirmation' => 'the-owners-own',
    ])->assertSessionHasNoErrors();

    ($this->expectLockedOut)();
});

it('locks them out when the owner accepts an invitation', function () {
    $this->post(AccountInvitation::url($this->squatted), [
        'password' => 'the-owners-own', 'password_confirmation' => 'the-owners-own', 'terms' => '1',
    ])->assertRedirect(route('dashboard'));

    ($this->expectLockedOut)();
});

it('locks them out before a walk-in item is added to the account', function (Closure $details) {
    $event = Event::factory()->create(['starts_at' => now()->startOfDay(), 'ends_at' => now()->endOfDay()]);
    $this->actingAs(User::factory()->volunteer()->create())->post(route('events.walk-in.store', $event), [
        'category_id' => Category::factory()->create()->id, 'description' => 'Lamp', 'issue' => 'Dim', 'powered' => 'mains', 'disclaimer' => '1',
        ...$details->call($this),
    ])->assertSessionHasNoErrors();

    expect(Item::query()->sole()->user_id)->toBe($this->squatted->id);
    ($this->expectLockedOut)();
    Notification::assertSentToTimes($this->squatted, AccountInvitation::class, 1);
})->with([
    'typing the address' => [fn () => ['name' => 'Victor', 'email' => 'victim@example.com']],
    'choosing them from the search' => [fn () => ['person_id' => $this->squatted->id]],
]);

it('sends one invitation however many items a visitor brings', function () {
    $event = Event::factory()->create(['starts_at' => now()->startOfDay(), 'ends_at' => now()->endOfDay()]);
    $category = Category::factory()->create();
    $this->actingAs(User::factory()->volunteer()->create());

    foreach (['Lamp', 'Radio'] as $item) {
        $this->post(route('events.walk-in.store', $event), [
            'name' => 'Wanda', 'email' => 'wanda@example.com', 'category_id' => $category->id,
            'description' => $item, 'issue' => 'Broken', 'powered' => 'mains', 'disclaimer' => '1',
        ])->assertSessionHasNoErrors();
    }

    Notification::assertSentToTimes(User::query()->where('email', 'wanda@example.com')->sole(), AccountInvitation::class, 1);
});

it('leaves a confirmed account\'s passkeys alone when its password is reset', function () {
    $this->squatted->markEmailAsVerified();

    $this->post(route('password.update'), [
        'token' => Password::createToken($this->squatted), 'email' => 'victim@example.com',
        'password' => 'a-new-password', 'password_confirmation' => 'a-new-password',
    ])->assertSessionHasNoErrors();

    expect($this->squatted->passkeys()->count())->toBe(1);
});

it('logs out other devices when the password changes', function () {
    $user = User::factory()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->get(route('dashboard'))->assertOk();

    // Somewhere else, the password is changed.
    User::query()->findOrFail($user->id)->update(['password' => 'something-new']);
    Auth::forgetGuards();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

describe('changing your own email address', function () {
    beforeEach(function () {
        $this->user = User::factory()->create(['name' => 'Pat', 'email' => 'old@example.com']);
        $this->actingAs($this->user);
        $this->change = fn (string $email, ?string $password = 'password') => $this->patch(route('profile.update'), [
            'name' => 'Pat', 'email' => $email, 'current_password' => $password,
        ]);
    });

    it('needs the password, and tells the old address', function () {
        ($this->change)('new@example.com', null)->assertSessionHasErrors('current_password');
        ($this->change)('new@example.com', 'wrong')->assertSessionHasErrors('current_password');
        expect($this->user->fresh()->email)->toBe('old@example.com');
        Notification::assertNothingSent();

        ($this->change)('new@example.com')->assertSessionHasNoErrors();
        expect($this->user->fresh())->email->toBe('new@example.com')->email_verified_at->toBeNull();
        Notification::assertSentOnDemand(EmailAddressChanged::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'old@example.com');
    });

    it('emails the new address a link to confirm it', function (bool $wasConfirmed) {
        $this->user->forceFill(['email_verified_at' => $wasConfirmed ? now() : null])->save();

        ($this->change)('new@example.com')->assertSessionHasNoErrors();

        Notification::assertSentToTimes($this->user, VerifyEmail::class, 1);
        Notification::assertSentTo($this->user, VerifyEmail::class, fn ($notification, $channels, $notifiable) => $notifiable->routeNotificationFor('mail') === 'new@example.com');
    })->with(['old address confirmed' => true, 'old address never confirmed' => false]);

    it('needs no password to change only the name', function () {
        $this->patch(route('profile.update'), ['name' => 'Patricia', 'email' => 'old@example.com'])->assertSessionHasNoErrors();

        expect($this->user->fresh()->name)->toBe('Patricia');
        Notification::assertNothingSent();
    });

    it('is limited, counting failed tries, but saving your name is not', function () {
        foreach (range(1, 10) as $try) {
            ($this->change)("guess{$try}@example.com", 'wrong')->assertSessionHasErrors();
        }

        ($this->change)('one-more@example.com')->assertTooManyRequests();
        $this->patch(route('profile.update'), ['name' => 'Pat', 'email' => 'old@example.com'])->assertSessionHasNoErrors();
    });
});

it('gives the same answer to a password reset whether or not there is an account', function () {
    $answer = fn (string $email) => $this->post(route('password.email'), ['email' => $email])->assertSessionHasNoErrors()->getSession()->get('status');

    expect($answer('victim@example.com'))->toBe($answer('nobody@example.com'))->not->toBeEmpty();
    Notification::assertSentTo($this->squatted, ResetPassword::class);
});

it('limits offers to help, as each one emails the organisers', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 10) as $try) {
        $this->post(route('volunteering.apply'));
    }

    $this->post(route('volunteering.apply'))->assertTooManyRequests();
});

it('clears saved pages on logging out', function () {
    $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect('/')->assertSessionHas('inertia.clear_history', true);
});
