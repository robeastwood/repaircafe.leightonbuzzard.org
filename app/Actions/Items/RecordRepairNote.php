<?php

namespace App\Actions\Items;

use App\Enums\ItemStatus;
use App\Jobs\EmailRepairUpdates;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordRepairNote
{
    /**
     * Add to an item's repair history, changing its status if one is given.
     */
    public function handle(Item $item, User $author, ?string $text, ?ItemStatus $status = null): Note
    {
        return DB::transaction(function () use ($item, $author, $text, $status) {
            $item = Item::query()->lockForUpdate()->findOrFail($item->id);

            $note = new Note(['note' => $text ?? '']);
            $note->status_orig = $item->status;
            $note->status_new = $status ?? $item->status;
            $note->is_email_due = true;
            $note->user()->associate($author);
            $item->notes()->save($note);

            $item->forceFill(['status' => $note->status_new])->save();

            // An owner's own comments say nothing about how the repair went.
            if ($author->can('updateStatus', $item)) {
                $this->recordOutcome($item);
            }

            EmailRepairUpdates::dispatch($item);

            return $note;
        });
    }

    /**
     * The outcome of an event is how the item stood at the end of the day.
     * A note written up shortly afterwards counts if there was none on the
     * day. The import of old records follows the same rule.
     */
    private function recordOutcome(Item $item): void
    {
        $booking = $item->bookings()
            ->with('event')
            ->whereNotNull('checked_in_at')
            ->latest('checked_in_at')
            ->latest('id')
            ->first();

        if ($booking?->event === null) {
            return;
        }

        $day = $booking->event->starts_at->startOfDay();
        $isOnTheDay = now()->isSameDay($day);
        $isSoonAfter = now()->isBefore($day->addDays(Booking::LATE_NOTE_DAYS + 1));

        if ($isOnTheDay || ($isSoonAfter && $booking->outcome === null)) {
            $booking->update(['outcome' => $item->status]);
        }
    }
}
