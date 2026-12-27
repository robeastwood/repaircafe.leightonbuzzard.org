<?php

namespace App\Actions\Bookings;

use App\Enums\Attendance;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageRsvp
{
    public function attend(User $user, Event $event, Attendance $attendance): void
    {
        $this->ensureNotFinished($event);

        $permission = $attendance->requiredPermission();

        if ($permission !== null && $user->cannot($permission)) {
            throw ValidationException::withMessages([
                'attendance' => __('You need to be approved before you can sign up to help.'),
            ]);
        }

        $event->rsvps()->updateOrCreate(['user_id' => $user->id], ['attendance' => $attendance]);
    }

    /**
     * Someone who is not coming cannot bring their items either, so those
     * bookings go too. Items already checked in stay.
     */
    public function cancel(User $user, Event $event): void
    {
        $this->ensureNotFinished($event);

        DB::transaction(function () use ($user, $event) {
            $event->bookings()
                ->whereNull('checked_in_at')
                ->whereIn('item_id', $user->items()->select('id'))
                ->delete();

            $event->rsvps()->whereBelongsTo($user)->delete();
        });
    }

    private function ensureNotFinished(Event $event): void
    {
        if ($event->hasFinished()) {
            throw ValidationException::withMessages(['attendance' => __('This event has finished.')]);
        }
    }
}
