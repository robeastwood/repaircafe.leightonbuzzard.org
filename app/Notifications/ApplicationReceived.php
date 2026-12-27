<?php

namespace App\Notifications;

use App\Models\RoleApplication;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class ApplicationReceived extends EmailNotification
{
    public function __construct(public RoleApplication $application) {}

    public function toMail(User $user): MailMessage
    {
        $this->application->loadMissing(['user', 'role']);

        return $this->mail($user, __('New offer to help'))
            ->line($this->html(__(':name has offered to help as: :role.', [
                'name' => $this->plain($this->application->user->name),
                'role' => $this->plain($this->application->role->name),
            ])))
            ->action(__('Review the offer'), route('admin.applications.index'));
    }
}
