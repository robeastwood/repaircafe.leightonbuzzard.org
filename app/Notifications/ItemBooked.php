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
        return $this->mail($user, __('Your item is booked in for :day', ['day' => $this->day($this->event)]))
            ->line($this->html(__(':item is booked in for :day, :place.', [
                'item' => $this->plain($this->item->description),
                'day' => $this->day($this->event),
                'place' => $this->timeAndPlace($this->event),
            ])))
            ->line(__('Its number is :id. Give this or your name when you arrive.', ['id' => $this->item->id]))
            ->line(__('Bring any leads, chargers or parts that go with it. Our fixers are volunteers, and we can’t promise that every item will be looked at or fixed.'))
            ->action(__('See your booking'), route('items.show', $this->item))
            ->line(__('If you can’t come, please cancel the booking so that we know.'));
    }
}
