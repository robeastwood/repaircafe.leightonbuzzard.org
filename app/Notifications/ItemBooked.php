<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class ItemBooked extends EmailNotification
{
    public function __construct(public Item $item, public Event $event) {}

    public function toMail(User $user): MailMessage
    {
        return $this->mail($user, __('Item :id is booked in for :day', ['id' => $this->item->id, 'day' => $this->day($this->event)]))
            ->line(__('Your item number is **:id**. Give it when you arrive, as we use it to keep track of the repair.', ['id' => $this->item->id]))
            ->line($this->html(__(':item is booked in for :day, :place.', [
                'item' => $this->plain($this->item->description),
                'day' => $this->day($this->event),
                'place' => $this->timeAndPlace($this->event),
            ])))
            ->line(__('Bring any leads, chargers or parts that go with it. Our fixers are volunteers, and we can’t promise that every item will be looked at or fixed.'))
            ->action(__('See your booking'), route('items.show', $this->item))
            ->line(__('If you can’t come, please cancel the booking so that we know.'));
    }
}
