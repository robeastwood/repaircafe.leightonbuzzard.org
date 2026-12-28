<?php

use Carbon\CarbonInterface;
use Cron\CronExpression;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

test('dates use UK local time so imported event times stay correct', function () {
    expect(config('app.timezone'))->toBe('Europe/London')
        ->and(now()->timezoneName)->toBe('Europe/London');
});

// Without this, MySQL shifts TIMESTAMP columns by an hour in summer depending on
// the server's own time zone.
test('database connections do not depend on the server time zone', function (string $connection) {
    expect(config("database.connections.{$connection}.timezone"))->toBe('+00:00');
})->with(['mysql', 'legacy']);

test('production can send through Postmark', function () {
    config(['services.postmark.key' => 'test-token']);

    // Fails if the package it needs is missing.
    expect((string) Mail::mailer('postmark')->getSymfonyTransport())->toStartWith('postmark+api://');
});

// Cloud wakes the sleeping site whenever a task's cron expression is due, and
// ignores limits such as between(). Frequent tasks would keep it awake.
test('scheduled tasks only wake the site twice a day', function () {
    $day = today();

    $wakeUps = collect(range(0, 24 * 60 - 1))
        ->map(fn (int $minute) => $day->addMinutes($minute))
        ->filter(fn (CarbonInterface $time) => collect(Schedule::events())
            ->contains(fn (Event $task) => (new CronExpression($task->expression))->isDue($time, $task->timezone)))
        ->map(fn (CarbonInterface $time) => $time->format('H:i'));

    expect($wakeUps->values()->all())->toBe(['09:00', '18:00']);
});
