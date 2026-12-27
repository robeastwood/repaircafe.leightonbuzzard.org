<?php

use App\Console\Commands\SendEventRemindersCommand;
use Illuminate\Support\Facades\Schedule;

// Tries every hour of the day before, so a missed run is caught up with. Each
// event is only ever reminded about once.
Schedule::command(SendEventRemindersCommand::class)->hourly()->between('9:00', '20:00')->withoutOverlapping()->onOneServer();

Schedule::command('auth:clear-resets')->daily()->onOneServer();
Schedule::command('queue:prune-failed', ['--hours' => 24 * 30])->daily()->onOneServer();
