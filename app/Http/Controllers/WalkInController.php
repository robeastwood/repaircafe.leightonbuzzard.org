<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CheckInWalkIn;
use App\Enums\PowerSource;
use App\Http\Requests\Events\WalkInRequest;
use App\Http\Resources\EventResource;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WalkInController extends Controller
{
    public function create(Request $request, Event $event): Response
    {
        Gate::authorize('checkIn', $event);

        $person = $request->filled('person') ? User::query()->findOrFail($request->integer('person')) : null;

        return Inertia::render('events/WalkIn', [
            'event' => new EventResource($event->load('venue')),
            'person' => $person?->only(['id', 'name', 'email']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'powered']),
            'powerSources' => PowerSource::options(),
        ]);
    }

    public function store(WalkInRequest $request, Event $event, CheckInWalkIn $checkInWalkIn): RedirectResponse
    {
        $item = $checkInWalkIn->handle(
            $event,
            $request->itemAttributes(),
            $request->visitor(),
            $request->input('name'),
            $request->input('email'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Checked in as item :id for :name.', [
            'id' => $item->id,
            'name' => $item->ownerName(),
        ])]);

        // Search for the new item, so its card can be printed or another added.
        return to_route('events.check-in.index', ['event' => $event, 'search' => $item->id]);
    }
}
