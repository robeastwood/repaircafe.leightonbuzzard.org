<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * An item booked into an event.
 *
 * @property int $id
 * @property int $event_id
 * @property int $item_id
 * @property int|null $repairer_id
 * @property CarbonImmutable|null $checked_in_at
 * @property ItemStatus|null $outcome
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Event|null $event
 * @property-read Item|null $item
 */
class Booking extends Pivot
{
    /** How long after an event a repair note still counts towards its outcome. */
    public const int LATE_NOTE_DAYS = 3;

    protected $table = 'event_item';

    public $incrementing = true;

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function repairer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repairer_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'outcome' => ItemStatus::class,
        ];
    }
}
