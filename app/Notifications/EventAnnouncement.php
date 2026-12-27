<?php

namespace App\Notifications;

use App\Models\EventMessage;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\HtmlString;

class EventAnnouncement extends EmailNotification
{
    public function __construct(public EventMessage $message) {}

    public function toMail(User $user): MailMessage
    {
        $event = $this->message->event ?? throw new \LogicException('A message always belongs to an event.');
        $mail = $this->mail($user, $this->message->subject);

        foreach (preg_split('/\R{2,}/', trim($this->message->body)) ?: [] as $paragraph) {
            // Escaped, and wrapped in a tag so that Markdown leaves it alone.
            $mail->line(new HtmlString('<p>'.nl2br(e($paragraph), false).'</p>'));
        }

        return $mail
            ->action(__('See the event'), route('events.show', $event))
            ->line(__('You are getting this because you are down for the repair cafe on :day.', ['day' => $this->day($event)]));
    }
}
