<?php

namespace App\Actions\Access;

use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Anyone can register with an address that is not theirs. Until it has been
 * confirmed, whoever set the account up may not be the person it names, so
 * make sure they cannot get back in once the real owner starts using it.
 */
class SecureUnconfirmedAccount
{
    /**
     * Lock the account and email its address a link for choosing a password.
     */
    public function invite(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Nobody knows this password. Changing it also ends open sessions.
            $user->forceFill(['password' => Str::password(40), 'invited_at' => now()])->save();
            $this->removeOtherWaysIn($user);

            $user->notify(new AccountInvitation);
        });
    }

    /**
     * Take away every way of logging in that does not need the password.
     */
    public function removeOtherWaysIn(User $user): void
    {
        $user->passkeys()->delete();
        $user->forceFill([
            'remember_token' => Str::random(60),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }
}
