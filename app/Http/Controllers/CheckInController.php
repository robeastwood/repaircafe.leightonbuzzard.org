<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CheckInItem;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CheckInController extends Controller
{
    private const int MAX_RESULTS = 20;

    /**
     * Everyone with something booked in or, when searching, anyone at all.
     */
    public function index(Request $request, Event $event): Response
    {
        Gate::authorize('checkIn', $event);

        $search = $request->string('search')->trim()->limit(100, '')->toString();

        return Inertia::render('events/CheckIn', [
            'event' => new EventResource($event->load('venue')),
            'isOpen' => $event->checkInHasOpened(),
            'search' => $search,
            'visitors' => collect([...$this->peopleWithAccounts($event, $search), ...$this->peopleWithout($event, $search)])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
        ]);
    }

    public function store(Request $request, Event $event, Item $item, CheckInItem $checkIn): RedirectResponse
    {
        Gate::authorize('checkIn', $event);

        $checkIn->handle($item, $event, $request->boolean('disclaimer'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item :id is checked in.', ['id' => $item->id])]);

        return back();
    }

    public function destroy(Event $event, Item $item, CheckInItem $checkIn): RedirectResponse
    {
        Gate::authorize('checkIn', $event);

        $checkIn->undo($item, $event);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item :id is no longer checked in.', ['id' => $item->id])]);

        return back();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function peopleWithAccounts(Event $event, string $search): array
    {
        return User::query()
            ->when(
                $search === '',
                fn (Builder $query) => $query->whereHas('items.bookings', fn (Builder $query) => $query->where('event_id', $event->id)),
                fn (Builder $query) => $query
                    ->when(
                        $this->itemNumber($search),
                        fn (Builder $query, int $number) => $query->whereHas('items', fn (Builder $query) => $query->whereKey($number)),
                        fn (Builder $query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"),
                    )
                    ->limit(self::MAX_RESULTS),
            )
            ->with([
                'items' => fn ($query) => $query
                    ->where(fn (Builder $query) => $this->relevantItems($query, $event, $search))
                    ->orderBy('id'),
                'items.category',
                'items.bookings' => fn ($query) => $query->where('event_id', $event->id),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                // The one they asked for comes first.
                'items' => $user->items
                    ->sortByDesc(fn (Item $item) => $item->id === $this->itemNumber($search))
                    ->map($this->describe(...))
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Items brought by people who never gave an email address.
     *
     * @return array<int, array<string, mixed>>
     */
    private function peopleWithout(Event $event, string $search): array
    {
        return Item::query()
            ->whereNull('user_id')
            ->where(fn (Builder $query) => $this->relevantItems($query, $event, $search))
            ->when($search !== '', fn (Builder $query) => $query
                ->when(
                    $this->itemNumber($search),
                    fn (Builder $query, int $number) => $query->whereKey($number),
                    fn (Builder $query) => $query->whereLike('visitor_name', "%{$search}%"),
                )
                ->limit(self::MAX_RESULTS))
            ->with(['category', 'bookings' => fn ($query) => $query->where('event_id', $event->id)])
            ->orderBy('id')
            ->get()
            ->map(fn (Item $item) => [
                'id' => null,
                'name' => $item->visitor_name,
                'email' => null,
                'items' => [$this->describe($item)],
            ])
            ->values()
            ->all();
    }

    /**
     * Items booked into this event and, when searching, others the visitor
     * may have brought along without booking.
     *
     * @param  Builder<Item>  $query
     */
    private function relevantItems(Builder $query, Event $event, string $search): void
    {
        $query->whereHas('bookings', fn (Builder $query) => $query->where('event_id', $event->id));

        if ($search !== '') {
            $query
                ->orWhere(fn (Builder $query) => $query->needingRepair())
                ->orWhere('id', $this->itemNumber($search));
        }
    }

    /**
     * The item meant by a search such as 123 or #123, or zero if it is not one.
     * A number is never matched against names and emails: digits are common in
     * email addresses, and would crowd out the item's owner.
     */
    private function itemNumber(string $search): int
    {
        $number = ltrim($search, '#');

        return ctype_digit($number) ? (int) $number : 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(Item $item): array
    {
        $booking = $item->bookings->first();

        return [
            'id' => $item->id,
            'description' => $item->description,
            'category' => $item->category->name,
            'disclaimer_accepted' => $item->disclaimer_accepted_at !== null,
            'is_booked' => $booking !== null,
            'checked_in_at' => $booking?->checked_in_at,
            'can_undo' => $booking?->checked_in_at !== null && $booking->outcome === null,
        ];
    }
}
