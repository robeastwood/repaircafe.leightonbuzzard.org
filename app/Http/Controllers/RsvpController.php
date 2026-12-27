<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\ManageRsvp;
use App\Http\Requests\Events\RsvpRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RsvpController extends Controller
{
    public function update(RsvpRequest $request, Event $event, ManageRsvp $rsvp): RedirectResponse
    {
        $rsvp->attend($request->user(), $event, $request->attendance());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks for letting us know. See you there!')]);

        return back();
    }

    public function destroy(Request $request, Event $event, ManageRsvp $rsvp): RedirectResponse
    {
        $rsvp->cancel($request->user(), $event);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You are no longer down to attend.')]);

        return back();
    }
}
