<?php

use App\Console\Commands\SendEventRemindersCommand;
use App\Console\Commands\SendRepairUpdatesCommand;
use Illuminate\Support\Facades\Schedule;

// Tries every hour of the day before, so a missed run is caught up with. Each
// event is only ever reminded about once.
Schedule::command(SendEventRemindersCommand::class)->hourly()->between('9:00', '20:00')->withoutOverlapping()->onOneServer();

// Not at night. Anything written late goes out in the morning.
Schedule::command(SendRepairUpdatesCommand::class)->everyTenMinutes()->between('8:00', '21:00')->withoutOverlapping()->onOneServer();

Schedule::command('auth:clear-resets')->daily()->onOneServer();
Schedule::command('queue:prune-failed', ['--hours' => 24 * 30])->daily()->onOneServer();
