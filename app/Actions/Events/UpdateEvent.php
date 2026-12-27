<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Notifications\EventChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class UpdateEvent
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(Event $event, array $attributes, bool $tellPeople): void
    {
        DB::transaction(function () use ($event, $attributes, $tellPeople) {
            $previousDay = $event->starts_at->format('l j F Y');

            $event->fill($attributes);

            if ($event->isDirty('starts_at')) {
                $event->reminders_sent_at = null;
            }

            $hasChanged = $event->isDirty(['venue_id', 'starts_at', 'ends_at']);
            $event->save();

            if ($hasChanged && $tellPeople && ! $event->hasFinished()) {
                $event->unsetRelation('venue');
                Notification::send($event->attendees()->get(), new EventChanged($event, $previousDay));
            }
        });
    }
}
