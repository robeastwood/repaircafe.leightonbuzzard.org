<?php

namespace App\Console\Commands;

use App\Actions\Items\SendRepairUpdates;
use Illuminate\Console\Command;

class SendRepairUpdatesCommand extends Command
{
    protected $signature = 'items:send-repair-updates
        {--now : Do not wait for items to have been quiet for an hour}';

    protected $description = 'Email owners and fixers about new notes on their items';

    public function handle(SendRepairUpdates $sendRepairUpdates): int
    {
        $count = $sendRepairUpdates->handle($this->option('now') ? 0 : SendRepairUpdates::QUIET_MINUTES);

        $this->info(trans_choice('{1} One item had news.|[0,*] :count items had news.', $count));

        return self::SUCCESS;
    }
}
