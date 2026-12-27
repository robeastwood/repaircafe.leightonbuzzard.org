<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RemovedRecordController extends Controller
{
    private const int MOST_RECENT = 100;

    public function index(): Response
    {
        Gate::authorize(Permission::RestoreRecords);

        return Inertia::render('admin/Removed', [
            'events' => Event::onlyTrashed()->with('venue')->latest('deleted_at')->limit(self::MOST_RECENT)->get()
                ->map(fn (Event $event) => [
                    'id' => $event->id,
                    'starts_at' => $event->starts_at,
                    'venue' => $event->venue->name,
                    'deleted_at' => $event->deleted_at,
                ]),
            'items' => Item::onlyTrashed()->with('user')->latest('deleted_at')->limit(self::MOST_RECENT)->get()
                ->map(fn (Item $item) => [
                    'id' => $item->id,
                    'description' => $item->description,
                    'owner' => $item->ownerName(),
                    'deleted_at' => $item->deleted_at,
                ]),
        ]);
    }

    public function restoreEvent(Event $event): RedirectResponse
    {
        Gate::authorize('restore', $event);

        $event->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The event is back.')]);

        return back();
    }

    public function restoreItem(Item $item): RedirectResponse
    {
        Gate::authorize('restore', $item);

        $item->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The item is back.')]);

        return back();
    }
}
