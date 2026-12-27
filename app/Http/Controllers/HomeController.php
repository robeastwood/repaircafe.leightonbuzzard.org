<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Models\Event;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $nextEvent = Event::query()->upcoming()->with('venue')->withCount(['items', 'fixers'])->first();

        return Inertia::render('Home', [
            'nextEvent' => $nextEvent ? new EventResource($nextEvent) : null,
            'skills' => $nextEvent?->availableSkills()->pluck('name') ?? [],
        ]);
    }
}
