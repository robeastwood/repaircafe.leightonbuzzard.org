<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Enums\Permission;
use App\Http\Resources\EventResource;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventItemController extends Controller
{
    /**
     * What there is to repair at an event, for the people helping there.
     */
    public function __invoke(Request $request, Event $event): Response
    {
        Gate::authorize('viewAny', Item::class);

        return Inertia::render('events/Items', [
            'event' => new EventResource($event->load('venue')),
            'items' => fn () => $event->bookings()
                ->whereHas('item')
                ->with(['item.category', 'item.user', 'repairer'])
                ->orderBy('item_id')
                ->get()
                ->map($this->describe(...)),
            'fixers' => fn () => $event->fixers()->orderBy('name')->get()
                ->map(fn ($fixer) => ['id' => $fixer->id, 'name' => $fixer->name]),
            'statuses' => ItemStatus::options(),
            'can' => [
                'assign' => $request->user()->can(Permission::CheckInItems),
                'take' => $request->user()->can(Permission::FixAtEvents),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(Booking $booking): array
    {
        $item = $booking->item ?? throw new \LogicException('Bookings are loaded with their item.');

        return [
            'id' => $item->id,
            'description' => $item->description,
            'issue' => $item->issue,
            'category' => $item->category->name,
            'status' => ['value' => $item->status, 'label' => $item->status->label()],
            'owner' => $item->ownerName(),
            'checked_in_at' => $booking->checked_in_at,
            'repairer' => $booking->repairer?->only(['id', 'name']),
        ];
    }
}
