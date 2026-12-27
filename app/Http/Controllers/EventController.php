<?php

namespace App\Http\Controllers;

use App\Actions\Events\CancelEvent;
use App\Actions\Events\UpdateEvent;
use App\Enums\Attendance;
use App\Http\Requests\Events\SaveEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\ItemResource;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $past = $request->boolean('past');

        $events = Event::query()
            ->when($past, fn ($query) => $query->past(), fn ($query) => $query->upcoming())
            ->with('venue')
            ->withCount(['items', 'fixers', 'helpers'])
            ->when($user, fn ($query) => $query->with(['rsvps' => fn ($query) => $query->whereBelongsTo($user)]))
            ->simplePaginate(20)
            ->withQueryString();

        return Inertia::render('events/Index', [
            'events' => EventResource::collection($events->items()),
            'past' => $past,
            'previousPage' => $events->previousPageUrl(),
            'nextPage' => $events->nextPageUrl(),
            'canCreate' => $user?->can('create', Event::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Event::class);

        return Inertia::render('events/Create', ['venues' => $this->venues()]);
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        $event = Event::query()->create($request->eventAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The event is added.')]);

        return to_route('events.show', $event);
    }

    public function edit(Event $event): Response
    {
        Gate::authorize('update', $event);

        return Inertia::render('events/Edit', [
            'eventId' => $event->id,
            // Formatted here, as the browser may be in another time zone.
            'values' => [
                'venue_id' => $event->venue_id,
                'date' => $event->starts_at->format('Y-m-d'),
                'start_time' => $event->starts_at->format('H:i'),
                'end_time' => $event->ends_at->format('H:i'),
            ],
            'venues' => $this->venues($event),
            'peopleToTell' => $event->hasFinished() ? 0 : $event->attendees()->whereNotNull('email_verified_at')->count(),
        ]);
    }

    public function update(SaveEventRequest $request, Event $event, UpdateEvent $updateEvent): RedirectResponse
    {
        $updateEvent->handle($event, $request->eventAttributes(), $request->boolean('tell_people'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your changes are saved.')]);

        return to_route('events.show', $event);
    }

    public function destroy(Event $event, CancelEvent $cancelEvent): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $cancelEvent->handle($event);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The event is cancelled.')]);

        return to_route('events.index');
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
            'can' => [
                'checkIn' => $user?->can('checkIn', $event) ?? false,
                'viewItems' => $user?->can('viewAny', Item::class) ?? false,
                'printCards' => $user?->can('printCards', $event) ?? false,
                'email' => $user?->can('email', $event) ?? false,
                'update' => $user?->can('update', $event) ?? false,
                'delete' => $user?->can('delete', $event) ?? false,
            ],
        ]);
    }

    /**
     * The venues in use, plus the event's own if that has been retired.
     *
     * @return Collection<int, Venue>
     */
    private function venues(?Event $event = null): Collection
    {
        return Venue::query()
            ->withTrashed()
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $event?->venue_id))
            ->orderBy('name')
            ->get(['id', 'name']);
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
