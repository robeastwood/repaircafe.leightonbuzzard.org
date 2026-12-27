<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the old address, in case it was not the owner who changed it.
 */
class EmailAddressChanged extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your email address was changed'))
            ->replyTo(config('mail.contact_address'))
            ->greeting(__('Hello,'))
            ->line(__('The email address for your Repair Cafe Leighton Buzzard account has been changed, so we will no longer use this one.'))
            ->line(__('If you did this, there is nothing else to do. If you didn’t, please reply to this email straight away.'))
            ->salutation(__('Repair Cafe Leighton Buzzard'));
    }
}
