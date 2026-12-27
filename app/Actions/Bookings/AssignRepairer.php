<?php

namespace App\Actions\Bookings;

use App\Enums\Permission;
use App\Models\Booking;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignRepairer
{
    /**
     * Give a booked item to a fixer, or to nobody.
     */
    public function handle(User $assigner, Event $event, Booking $booking, ?User $repairer): void
    {
        DB::transaction(function () use ($assigner, $event, $booking, $repairer) {
            // Two fixers may tap "I'll take this" at the same moment.
            $booking = Booking::query()->with('repairer')->lockForUpdate()->findOrFail($booking->id);

            if ($repairer !== null) {
                $this->ensureFixing($assigner, $event, $repairer);
                $this->ensureFree($assigner, $booking, $repairer);
            }

            $booking->update(['repairer_id' => $repairer?->id]);
        });
    }

    private function ensureFixing(User $assigner, Event $event, User $repairer): void
    {
        $isFixing = $event->fixers()->whereKey($repairer->id)->exists()
            || ($repairer->is($assigner) && $assigner->can(Permission::FixAtEvents));

        if (! $isFixing) {
            throw ValidationException::withMessages([
                'repairer_id' => __(':name is not down to fix at this event.', ['name' => $repairer->name]),
            ]);
        }
    }

    /**
     * Only people running check-in may move an item from one fixer to another.
     */
    private function ensureFree(User $assigner, Booking $booking, User $repairer): void
    {
        $current = $booking->repairer;

        if ($current !== null && ! $current->is($repairer) && $assigner->cannot(Permission::CheckInItems)) {
            throw ValidationException::withMessages([
                'repairer_id' => __(':name has already taken this item.', ['name' => $current->name]),
            ]);
        }
    }
}
