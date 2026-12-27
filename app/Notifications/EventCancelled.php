<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class EventCancelled extends EmailNotification
{
    public function __construct(public Event $event) {}

    public function toMail(User $user): MailMessage
    {
        return $this->mail($user, __('Cancelled: repair cafe on :day', ['day' => $this->day($this->event)]))
            ->line($this->html(__('We’re sorry, the repair cafe on :day, :place, is cancelled.', [
                'day' => $this->day($this->event),
                'place' => $this->timeAndPlace($this->event),
            ])))
            ->line(__('Anything you booked in is still in your list, so you can book it into another event.'))
            ->action(__('See upcoming events'), route('events.index'));
    }
}
