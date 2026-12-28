<?php

use App\Console\Commands\SendEventRemindersCommand;
use Illuminate\Support\Facades\Schedule;

// The live site sleeps when nobody is using it, and every time listed here wakes
// it up. Keep everything at 9:00 and 18:00. Limits such as between() do not
// help: the site is still woken, only to find there is nothing to do.

// The day before, with a second try in the evening. Each event is only ever
// reminded about once.
Schedule::command(SendEventRemindersCommand::class)->twiceDaily(9, 18)->onOneServer();

Schedule::command('auth:clear-resets')->dailyAt('9:00')->onOneServer();
Schedule::command('queue:prune-failed', ['--hours' => 24 * 30])->dailyAt('9:00')->onOneServer();
