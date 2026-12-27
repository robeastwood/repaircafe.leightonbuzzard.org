<?php

namespace App\Http\Controllers;

use App\Actions\Access\SecureUnconfirmedAccount;
use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lets a visitor added at check-in set a password, from the link in their
 * invitation. The signature proves that they can read the email address.
 */
class ClaimAccountController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request, User $user, string $hash): Response|RedirectResponse
    {
        $this->ensureAddressMatches($user, $hash);

        if ($user->hasVerifiedEmail()) {
            return to_route('login')->with('status', __('You already have a password. Log in, or choose “Forgot password” to set a new one.'));
        }

        return Inertia::render('auth/ClaimAccount', [
            'name' => $user->name,
            'email' => $user->email,
            // The form goes back to this same signed address.
            'url' => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, User $user, string $hash, SecureUnconfirmedAccount $secureAccount): RedirectResponse
    {
        $this->ensureAddressMatches($user, $hash);
        abort_if($user->hasVerifiedEmail(), 403);

        $input = $request->validate([
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], ['terms.accepted' => __('Please read and accept the policies.')]);

        $secureAccount->removeOtherWaysIn($user);
        $user->forceFill(['password' => $input['password'], 'email_verified_at' => now()])->save();
        event(new Verified($user));

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Welcome! Your account is ready.')]);

        return to_route('dashboard');
    }

    private function ensureAddressMatches(User $user, string $hash): void
    {
        abort_unless(hash_equals(sha1($user->email), $hash), 403);
    }
}
