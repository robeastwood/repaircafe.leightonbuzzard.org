<?php

namespace App\Actions\Items;

use App\Actions\Bookings\BookItem;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateItem
{
    public function __construct(private BookItem $bookItem) {}

    /**
     * Add an item whose owner has accepted the repair disclaimer. Visitors
     * without an account leave just a name.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?User $owner, array $attributes, ?Event $event = null, ?string $visitorName = null): Item
    {
        return DB::transaction(function () use ($owner, $attributes, $event, $visitorName) {
            $item = new Item($attributes);
            $item->user()->associate($owner);
            $item->visitor_name = $visitorName;
            $item->disclaimer_accepted_at = now();
            $item->save();

            if ($event !== null) {
                $this->bookItem->handle($item, $event);
            }

            return $item;
        });
    }
}
