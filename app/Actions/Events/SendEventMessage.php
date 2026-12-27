<?php

namespace App\Actions\Events;

use App\Enums\MessageAudience;
use App\Models\Event;
use App\Models\EventMessage;
use App\Models\User;
use App\Notifications\EventAnnouncement;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class SendEventMessage
{
    /**
     * Email the people coming to an event, one by one so that nobody sees
     * anyone else's address.
     */
    public function handle(User $sender, Event $event, MessageAudience $audience, string $subject, string $body): EventMessage
    {
        return DB::transaction(function () use ($sender, $event, $audience, $subject, $body) {
            $recipients = $this->recipients($event, $audience)->get();

            if ($recipients->isEmpty()) {
                throw ValidationException::withMessages(['audience' => __('There is nobody to send this to.')]);
            }

            $message = new EventMessage(['audience' => $audience, 'subject' => $subject, 'body' => $body]);
            $message->sender()->associate($sender);
            $message->event()->associate($event);
            $message->recipients_count = $recipients->count();
            $message->save();

            Notification::send($recipients, new EventAnnouncement($message));

            return $message;
        });
    }

    /**
     * @return BelongsToMany<User, Event, covariant \App\Models\Rsvp, 'rsvp'>
     */
    public function recipients(Event $event, MessageAudience $audience): BelongsToMany
    {
        return $event->attendees()
            ->wherePivotIn('attendance', $audience->attendances())
            ->whereNotNull('email_verified_at');
    }
}
