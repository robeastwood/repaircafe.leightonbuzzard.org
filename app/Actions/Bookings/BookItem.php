<?php

namespace App\Actions\Bookings;

use App\Models\Event;
use App\Models\Item;
use App\Notifications\ItemBooked;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookItem
{
    /**
     * Book an item into an event, and note that its owner is coming.
     */
    public function handle(Item $item, Event $event): void
    {
        if ($event->hasFinished()) {
            throw ValidationException::withMessages(['event_id' => __('This event has finished.')]);
        }

        if ($item->disclaimer_accepted_at === null) {
            throw ValidationException::withMessages(['disclaimer' => __('Please read and accept the repair disclaimer first.')]);
        }

        DB::transaction(function () use ($item, $event) {
            if ($event->book($item)->wasRecentlyCreated) {
                $item->user?->notify(new ItemBooked($item, $event));
            }
        });
    }
}
