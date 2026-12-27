<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EventCardsController extends Controller
{
    /**
     * Cards to print and attach to items: every one at the event, or just one.
     */
    public function __invoke(Request $request, Event $event): Response
    {
        Gate::authorize('printCards', $event);

        $items = $event->items()
            ->when($request->filled('item'), fn ($query) => $query->whereKey($request->integer('item')))
            ->with(['category', 'user'])
            ->orderBy('items.id')
            ->get();

        return Inertia::render('events/Cards', [
            'event' => new EventResource($event->load('venue')),
            'items' => $items->map(fn (Item $item) => [
                'id' => $item->id,
                'description' => $item->description,
                'issue' => $item->issue,
                'category' => $item->category->name,
                'powered' => $item->powered->label(),
                'status' => $item->status->label(),
                'owner' => $item->ownerName(),
            ]),
        ]);
    }
}
