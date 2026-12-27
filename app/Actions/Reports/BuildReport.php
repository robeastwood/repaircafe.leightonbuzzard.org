<?php

namespace App\Actions\Reports;

use App\Enums\Attendance;
use App\Enums\ItemStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Rsvp;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Figures for the events that finished between two dates, both included.
 */
class BuildReport
{
    /**
     * @return array{
     *     events: list<array<string, mixed>>,
     *     totals: array<string, int|null>,
     *     categories: list<array<string, mixed>>,
     *     volunteers: list<array<string, mixed>>,
     * }
     */
    public function handle(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $finished = fn (Builder $query) => $query
            ->whereBetween('starts_at', [$from->startOfDay(), $to->endOfDay()])
            ->where('ends_at', '<', now());

        $events = Event::query()->tap($finished)->with('venue')->oldest('starts_at')->get();
        $bookings = Booking::query()
            ->whereHas('event', $finished)
            ->whereHas('item')
            ->with('item.category')
            ->get();
        $rsvps = Rsvp::query()->whereHas('event', $finished)->with('user')->get();

        return [
            'events' => array_values($events->map(fn (Event $event) => [
                'id' => $event->id,
                'starts_at' => $event->starts_at,
                'venue' => $event->venue->name,
                ...$this->itemFigures($bookings->where('event_id', $event->id)),
                ...$this->peopleFigures($rsvps->where('event_id', $event->id)),
            ])->all()),
            'totals' => [
                'events' => $events->count(),
                ...$this->itemFigures($bookings),
                ...$this->peopleFigures($rsvps),
            ],
            'categories' => $this->categories($bookings),
            'volunteers' => $this->volunteers($rsvps, $bookings),
        ];
    }

    /**
     * The repair rate leaves out items whose outcome nobody wrote down, as
     * counting them either way would be a guess.
     *
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, int|null>
     */
    private function itemFigures(Collection $bookings): array
    {
        $checkedIn = $bookings->whereNotNull('checked_in_at');
        $outcomes = $checkedIn->whereNotNull('outcome')->countBy(fn (Booking $booking) => $booking->outcome->value ?? '');
        $fixed = $outcomes->get(ItemStatus::Fixed->value, 0);
        $known = $outcomes->sum();

        return [
            'booked' => $bookings->count(),
            'checked_in' => $checkedIn->count(),
            'no_shows' => $bookings->count() - $checkedIn->count(),
            'fixed' => $fixed,
            'awaiting_parts' => $outcomes->get(ItemStatus::AwaitingParts->value, 0),
            'unfixable' => $outcomes->get(ItemStatus::Unfixable->value, 0),
            'unfinished' => $outcomes->only([ItemStatus::Broken->value, ItemStatus::Assessed->value])->sum(),
            'not_recorded' => $checkedIn->count() - $known,
            'repair_rate' => $known > 0 ? (int) round($fixed / $known * 100) : null,
        ];
    }

    /**
     * Sign-ups, once per event: someone at three events counts three times.
     *
     * @param  Collection<int, Rsvp>  $rsvps
     * @return array<string, int>
     */
    private function peopleFigures(Collection $rsvps): array
    {
        return [
            'visitors' => $rsvps->where('attendance', Attendance::Visiting)->count(),
            'fixers' => $rsvps->where('attendance', Attendance::Fixing)->count(),
            'helpers' => $rsvps->where('attendance', Attendance::Helping)->count(),
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return list<array<string, mixed>>
     */
    private function categories(Collection $bookings): array
    {
        return array_values($bookings
            ->whereNotNull('checked_in_at')
            ->groupBy(fn (Booking $booking) => $booking->item->category->name ?? '')
            ->map(fn (Collection $bookings, string $name) => ['name' => $name, ...$this->itemFigures($bookings)])
            ->sortBy([['checked_in', 'desc'], ['name', 'asc']])
            ->all());
    }

    /**
     * @param  Collection<int, Rsvp>  $rsvps
     * @param  Collection<int, Booking>  $bookings
     * @return list<array<string, mixed>>
     */
    private function volunteers(Collection $rsvps, Collection $bookings): array
    {
        $repairs = $bookings
            ->filter(fn (Booking $booking) => $booking->repairer_id !== null && $booking->outcome !== null)
            ->countBy('repairer_id');

        return array_values($rsvps
            ->where('attendance', '!=', Attendance::Visiting)
            ->groupBy('user_id')
            ->map(fn (Collection $attended, int $userId) => [
                'id' => $userId,
                'name' => $attended->first()?->user?->name,
                'events' => $attended->count(),
                'fixing' => $attended->where('attendance', Attendance::Fixing)->count(),
                'items' => $repairs->get($userId, 0),
            ])
            ->sortBy([['events', 'desc'], ['name', 'asc']])
            ->all());
    }
}
