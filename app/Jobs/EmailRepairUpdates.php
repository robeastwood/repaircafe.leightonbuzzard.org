<?php

namespace App\Jobs;

use App\Actions\Items\SendRepairUpdates;
use App\Models\Item;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * Queued for every new note. The first to run emails everything new on the
 * item, which leaves nothing for the others to do.
 */
#[DeleteWhenMissingModels]
class EmailRepairUpdates implements ShouldQueueAfterCommit
{
    use Queueable;

    /** Long enough to gather up a few quick notes, or to delete a mistake. */
    public const int DELAY_MINUTES = 2;

    public function __construct(public Item $item)
    {
        $this->delay(self::DELAY_MINUTES * 60);
    }

    public function handle(SendRepairUpdates $sendRepairUpdates): void
    {
        $sendRepairUpdates->handle($this->item);
    }
}
