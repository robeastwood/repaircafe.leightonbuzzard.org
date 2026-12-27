<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Notifications\EventReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SendEventRemindersCommand extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Remind people about events happening tomorrow, once per event';

    public function handle(): int
    {
        $tomorrow = Date::tomorrow();

        $events = Event::query()
            ->whereBetween('starts_at', [$tomorrow, $tomorrow->endOfDay()])
            ->whereNull('reminders_sent_at')
            ->get();

        foreach ($events as $event) {
            $count = DB::transaction(fn () => $this->remind($event));

            $this->info("Event {$event->id}: {$count} reminders queued.");
        }

        return self::SUCCESS;
    }

    private function remind(Event $event): int
    {
        // Claim the event first, so that two runs at once cannot both send.
        $claimed = Event::query()->whereKey($event->id)->whereNull('reminders_sent_at')->update(['reminders_sent_at' => now()]);

        if ($claimed === 0) {
            return 0;
        }

        $people = $event->attendees()
            ->whereNotNull('email_verified_at')
            ->where('wants_event_reminders', true)
            ->get();

        Notification::send($people, new EventReminder($event->refresh()));

        return $people->count();
    }
}
