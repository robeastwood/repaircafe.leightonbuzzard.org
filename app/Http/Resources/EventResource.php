<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What anyone may know about an event. Never add people's names here.
 *
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'has_finished' => $this->hasFinished(),
            'venue' => [
                'name' => $this->venue->name,
                'description' => $this->venue->description,
            ],
            'items_count' => $this->whenCounted('items'),
            'fixers_count' => $this->whenCounted('fixers'),
            'helpers_count' => $this->whenCounted('helpers'),
            // Loaded for the signed-in person only.
            'my_attendance' => $this->whenLoaded('rsvps', fn () => $this->rsvps->first()?->attendance),
        ];
    }
}
