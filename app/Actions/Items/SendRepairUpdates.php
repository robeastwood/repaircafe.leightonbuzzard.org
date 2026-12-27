<?php

namespace App\Actions\Items;

use App\Models\Item;
use App\Models\Note;
use App\Models\User;
use App\Notifications\RepairUpdate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Email people about new notes on their items. Notes are held back until an
 * item has been quiet for a while, so that a burst of them makes one email.
 */
class SendRepairUpdates
{
    public const int QUIET_MINUTES = 60;

    /**
     * @return int how many items had news
     */
    public function handle(int $quietMinutes = self::QUIET_MINUTES): int
    {
        $items = Item::query()
            ->whereHas('notes', fn (Builder $query) => $query->where('is_email_due', true))
            ->whereDoesntHave('notes', fn (Builder $query) => $query
                ->where('is_email_due', true)
                ->where('created_at', '>', now()->subMinutes($quietMinutes)))
            ->get();

        foreach ($items as $item) {
            DB::transaction(fn () => $this->send($item));
        }

        return $items->count();
    }

    private function send(Item $item): void
    {
        // Lock and claim the notes, so that two runs at once cannot both send.
        $notes = $item->notes()->where('is_email_due', true)->oldest()->oldest('id')->lockForUpdate()->get();
        $item->notes()->whereKey($notes->modelKeys())->update(['is_email_due' => false]);

        [$fromOwner, $fromOthers] = $notes->partition(
            fn (Note $note) => $note->user_id !== null && $note->user_id === $item->user_id,
        );

        $this->notify($item->user, $item, $fromOthers);
        $this->notify($this->fixer($item), $item, $fromOwner);
    }

    /**
     * @param  Collection<int, Note>  $notes
     */
    private function notify(?User $user, Item $item, Collection $notes): void
    {
        // The last check is for fixers who have since given up their role.
        if ($user !== null && $notes->isNotEmpty() && $user->wants_repair_updates && $user->can('view', $item)) {
            $user->notify(new RepairUpdate($item->withoutRelations(), $notes));
        }
    }

    /**
     * Whoever most recently took the item on, unless it is their own.
     */
    private function fixer(Item $item): ?User
    {
        $repairer = $item->bookings()
            ->whereNotNull('repairer_id')
            ->whereHas('event')
            ->with('repairer')
            ->latest('id')
            ->first()
            ?->repairer;

        return $repairer?->id === $item->user_id ? null : $repairer;
    }
}
