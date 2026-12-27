<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Models\RoleApplication;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class ApplicationReviewed extends EmailNotification
{
    public function __construct(public RoleApplication $application) {}

    public function toMail(User $user): MailMessage
    {
        $role = $this->plain($this->application->loadMissing('role')->role->name);

        if ($this->application->status === ApplicationStatus::Approved) {
            return $this->mail($user, __('You’re on the team'))
                ->line($this->html(__('Thank you for offering to help. You now have this role: :role.', ['role' => $role])))
                ->line(__('Choose the events you can come to, and say what you will be doing there.'))
                ->action(__('See upcoming events'), route('events.index'));
        }

        return $this->mail($user, __('Your offer to help'))
            ->line($this->html(__('Thank you for offering to help with this role: :role. We aren’t able to take you up on it at the moment.', ['role' => $role])))
            ->line(__('If you would like to talk about it, just reply to this email. You’re always welcome at our events.'));
    }
}
