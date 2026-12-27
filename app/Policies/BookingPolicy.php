<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * People running check-in can assign anyone. Fixers can take an item
     * themselves, and hand back one of their own.
     */
    public function assignRepairer(User $user, Booking $booking, ?User $repairer): bool
    {
        if ($user->can(Permission::CheckInItems)) {
            return true;
        }

        return $user->can(Permission::FixAtEvents)
            && ($repairer === null ? $booking->repairer_id === $user->id : $repairer->is($user));
    }
}
