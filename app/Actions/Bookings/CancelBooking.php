<?php

namespace App\Actions\Bookings;

use App\Models\Event;
use App\Models\Item;
use Illuminate\Validation\ValidationException;

class CancelBooking
{
    public function handle(Item $item, Event $event): void
    {
        $booking = $item->bookings()->whereBelongsTo($event)->firstOrFail();

        if ($booking->checked_in_at !== null || $event->hasFinished()) {
            throw ValidationException::withMessages([
                'event_id' => __('This item has already been to the event, so the booking cannot be cancelled.'),
            ]);
        }

        $booking->delete();
    }
}
