<?php

namespace App\Notifications;

use App\Models\EventMessage;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class EventAnnouncement extends EmailNotification
{
    public function __construct(public EventMessage $message) {}

    public function toMail(User $user): MailMessage
    {
        $event = $this->message->event ?? throw new \LogicException('A message always belongs to an event.');
        $mail = $this->mail($user, $this->message->subject);

        $this->quote($mail, $this->message->body);

        return $mail
            ->action(__('See the event'), route('events.show', $event))
            ->line(__('You are getting this because you are down for the repair cafe on :day.', ['day' => $this->day($event)]));
    }
}
