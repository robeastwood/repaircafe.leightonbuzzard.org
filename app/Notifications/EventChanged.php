<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class EventChanged extends EmailNotification
{
    public function __construct(public Event $event, public string $previousDay) {}

    public function toMail(User $user): MailMessage
    {
        return $this->mail($user, __('Change to the repair cafe on :day', ['day' => $this->previousDay]))
            ->line(__('The details of the repair cafe planned for :day have changed.', ['day' => $this->previousDay]))
            ->line($this->html(__('It is now on **:day**, :place.', [
                'day' => $this->day($this->event),
                'place' => $this->timeAndPlace($this->event),
            ])))
            ->line(__('Anything you booked in is still booked in.'))
            ->action(__('See the event'), route('events.show', $this->event))
            ->line(__('If you can no longer come, please let us know on the event’s page.'));
    }
}
