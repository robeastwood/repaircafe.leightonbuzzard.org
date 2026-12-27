<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Http\Resources\ItemResource;
use App\Models\Event;
use App\Models\RoleApplication;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $events = Event::query()
            ->upcoming()
            ->with(['venue', 'rsvps' => fn ($query) => $query->whereBelongsTo($user)])
            ->withCount(['items', 'fixers'])
            ->limit(3)
            ->get();

        $items = $user->items()->with(['category', 'bookings.event.venue'])->latest()->latest('id')->limit(5)->get();

        return Inertia::render('Dashboard', [
            'events' => EventResource::collection($events),
            'items' => ItemResource::collection($items),
            'applicationsToReview' => $user->can('viewAny', RoleApplication::class) ? RoleApplication::query()->pending()->count() : 0,
            'pendingApplications' => $user->roleApplications()->pending()->with('role')->get()->pluck('role.name'),
        ]);
    }
}
