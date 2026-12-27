<?php

namespace App\Notifications;

use App\Enums\Attendance;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class EventReminder extends EmailNotification
{
    public function __construct(public Event $event) {}

    /**
     * Plans may have changed while this was waiting in the queue.
     */
    public function shouldSend(User $user): bool
    {
        return ! $this->event->trashed()
            && ! $this->event->hasFinished()
            && $this->event->rsvps()->whereBelongsTo($user)->exists();
    }

    public function toMail(User $user): MailMessage
    {
        $attendance = $this->event->rsvps()->whereBelongsTo($user)->sole()->attendance;
        $items = $user->items()
            ->whereHas('bookings', fn ($query) => $query->whereBelongsTo($this->event))
            ->orderBy('id')
            ->get();

        $mail = $this->mail($user, __('See you on :day', ['day' => $this->day($this->event)]))
            ->line($this->html(__('This is a reminder that the next repair cafe is on :day, :place.', [
                'day' => $this->day($this->event),
                'place' => $this->timeAndPlace($this->event),
            ])));

        if ($attendance !== Attendance::Visiting) {
            $mail->line($attendance === Attendance::Fixing
                ? __('You are down to fix. :count booked in so far.', ['count' => $this->bookedItems()])
                : __('You are down to help. :count booked in so far.', ['count' => $this->bookedItems()]));
        }

        if ($items->isNotEmpty()) {
            $mail->line(__('You have booked in these. Give the item number when you arrive.'))
                ->lines($items->map(fn (Item $item) => $this->html(__('**Item :id**: :item', ['id' => $item->id, 'item' => $this->plain($item->description)]))));
        }

        return $mail
            ->action(__('See the event'), route('events.show', $this->event))
            ->line(__('If you can’t come, please let us know on the event’s page.'))
            ->line(__('You can turn these reminders off in [your settings](:url).', ['url' => route('profile.edit')]));
    }

    private function bookedItems(): string
    {
        return trans_choice('{1} One item is|[0,*] :count items are', $this->event->bookings()->count());
    }
}
