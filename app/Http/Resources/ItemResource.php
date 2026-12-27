<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Item
 */
class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'issue' => $this->issue,
            'status' => ['value' => $this->status, 'label' => $this->status->label()],
            'powered' => ['value' => $this->powered, 'label' => $this->powered->label()],
            'category' => ['id' => $this->category_id, 'name' => $this->category->name],
            'disclaimer_accepted' => $this->disclaimer_accepted_at !== null,
            'created_at' => $this->created_at,
            // Load these two only for people with items.view-any.
            'owner' => $this->whenLoaded('user', fn () => $this->ownerName()),
            'bookings' => $this->whenLoaded('bookings', fn () => $this->bookings
                ->filter(fn (Booking $booking) => $booking->event !== null)
                ->sortByDesc(fn (Booking $booking) => $booking->event->starts_at)
                ->values()
                ->map(fn (Booking $booking) => [
                    'event' => new EventResource($booking->event),
                    'checked_in_at' => $booking->checked_in_at,
                    'outcome' => $booking->outcome?->label(),
                    'repairer' => $booking->relationLoaded('repairer') ? $booking->repairer?->only(['id', 'name']) : null,
                    'can_cancel' => $booking->checked_in_at === null && ! $booking->event->hasFinished(),
                ])),
        ];
    }
}
