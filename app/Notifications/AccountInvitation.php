<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

/**
 * For visitors a volunteer added at check-in, so they can use the account.
 */
class AccountInvitation extends EmailNotification
{
    public const int VALID_DAYS = 30;

    /**
     * The only email that goes to an unconfirmed address: following the link
     * in it is what confirms the address.
     */
    public function via(User $user): array
    {
        return $user->hasVerifiedEmail() ? [] : ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return $this->mail($user, __('Follow your repair online'))
            ->line(__('Thank you for bringing something to Repair Cafe Leighton Buzzard. We have made you an account so that you can see how the repair went and book things in next time.'))
            ->action(__('Choose a password'), self::url($user))
            ->line(__('The link works for :days days.', ['days' => self::VALID_DAYS]))
            ->line(__('If you didn’t visit us, somebody has probably given the wrong address. You can ignore this email, or reply and we will delete the account.'));
    }

    public static function url(User $user): string
    {
        return URL::temporarySignedRoute('account.claim', now()->addDays(self::VALID_DAYS), [
            'user' => $user->id,
            // Stops working if the address is corrected.
            'hash' => sha1($user->email),
        ]);
    }
}
