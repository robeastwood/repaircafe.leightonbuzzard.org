<?php

namespace App\Http\Controllers;

use App\Enums\Attendance;
use App\Http\Resources\EventResource;
use App\Http\Resources\ItemResource;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $events = Event::query()
            ->upcoming()
            ->with('venue')
            ->withCount(['items', 'fixers', 'helpers'])
            ->when($user, fn ($query) => $query->with(['rsvps' => fn ($query) => $query->whereBelongsTo($user)]))
            ->get();

        return Inertia::render('events/Index', ['events' => EventResource::collection($events)]);
    }

    public function show(Request $request, Event $event): Response
    {
        $user = $request->user();

        $event->load('venue')->loadCount(['items', 'fixers', 'helpers']);

        if ($user) {
            $event->load(['rsvps' => fn ($query) => $query->whereBelongsTo($user)]);
        }

        return Inertia::render('events/Show', [
            'event' => new EventResource($event),
            'skills' => $event->availableSkills()->pluck('name'),
            'team' => $user?->can('viewTeam', $event) ? [
                'fixers' => $event->fixers()->orderBy('name')->pluck('name'),
                'helpers' => $event->helpers()->orderBy('name')->pluck('name'),
            ] : null,
            'attendanceOptions' => $user ? $this->attendanceOptions($user) : [],
            'myItems' => $user ? ItemResource::collection($this->itemsFor($user, $event)) : [],
            'bookableItems' => $user ? ItemResource::collection($this->bookableItems($user, $event)) : [],
        ]);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function attendanceOptions(User $user): array
    {
        $allowed = array_filter(Attendance::cases(), function (Attendance $attendance) use ($user) {
            $permission = $attendance->requiredPermission();

            return $permission === null || $user->can($permission);
        });

        return array_values(array_map(
            fn (Attendance $attendance) => ['value' => $attendance->value, 'label' => $attendance->label()],
            $allowed,
        ));
    }

    /**
     * @return Collection<int, Item>
     */
    private function itemsFor(User $user, Event $event)
    {
        return $user->items()
            ->whereHas('bookings', fn ($query) => $query->whereBelongsTo($event))
            ->with(['category', 'bookings' => fn ($query) => $query->whereBelongsTo($event)->with('event.venue')])
            ->oldest('id')
            ->get();
    }

    /**
     * @return Collection<int, Item>
     */
    private function bookableItems(User $user, Event $event)
    {
        if ($event->hasFinished()) {
            return $user->items()->getModel()->newCollection();
        }

        return $user->items()
            ->needingRepair()
            ->whereDoesntHave('bookings', fn ($query) => $query->whereBelongsTo($event))
            ->with('category')
            ->latest('id')
            ->get();
    }
}
