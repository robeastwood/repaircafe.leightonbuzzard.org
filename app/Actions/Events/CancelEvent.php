<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Notifications\EventCancelled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CancelEvent
{
    /**
     * Take an event off the site, telling the people who were coming.
     */
    public function handle(Event $event): void
    {
        DB::transaction(function () use ($event) {
            $event->delete();

            if (! $event->hasFinished()) {
                Notification::send($event->attendees()->get(), new EventCancelled($event));
            }
        });
    }
}
