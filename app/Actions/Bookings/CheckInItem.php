<?php

namespace App\Actions\Bookings;

use App\Models\Event;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckInItem
{
    /**
     * Record that an item has arrived, booking it in first if need be.
     *
     * Still possible once the event is over, so that paper records can be
     * caught up with. Those count as arriving before it ended.
     */
    public function handle(Item $item, Event $event, bool $disclaimerAccepted = false): void
    {
        if (! $event->checkInHasOpened()) {
            throw ValidationException::withMessages(['event' => __('Check-in opens on the day of the event.')]);
        }

        if ($item->disclaimer_accepted_at === null && ! $disclaimerAccepted) {
            throw ValidationException::withMessages(['disclaimer' => __('The visitor needs to accept the repair disclaimer first.')]);
        }

        DB::transaction(function () use ($item, $event) {
            if ($item->disclaimer_accepted_at === null) {
                $item->forceFill(['disclaimer_accepted_at' => now()])->save();
            }

            $booking = $event->book($item);

            if ($booking->checked_in_at === null) {
                $booking->update(['checked_in_at' => now()->min($event->ends_at)]);
            }
        });
    }

    /**
     * Take back a check-in made by mistake. The item stays booked in.
     */
    public function undo(Item $item, Event $event): void
    {
        $booking = $item->bookings()->whereBelongsTo($event)->firstOrFail();

        if ($booking->outcome !== null) {
            throw ValidationException::withMessages([
                'event' => __('A repair has already been recorded for this item, so it cannot be un-checked-in.'),
            ]);
        }

        $booking->update(['checked_in_at' => null]);
    }
}
