<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\BookItem;
use App\Actions\Bookings\CancelBooking;
use App\Http\Requests\Items\StoreBookingRequest;
use App\Models\Event;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, Item $item, BookItem $bookItem): RedirectResponse
    {
        if ($item->disclaimer_accepted_at === null) {
            $item->forceFill(['disclaimer_accepted_at' => now()])->save();
        }

        $bookItem->handle($item, Event::query()->findOrFail($request->integer('event_id')));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item :id is booked in.', ['id' => $item->id])]);

        return back();
    }

    public function destroy(Item $item, Event $event, CancelBooking $cancelBooking): RedirectResponse
    {
        Gate::authorize('update', $item);

        $cancelBooking->handle($item, $event);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The booking is cancelled.')]);

        return back();
    }
}
