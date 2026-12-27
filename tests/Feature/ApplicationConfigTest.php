<?php

use Illuminate\Support\Facades\Mail;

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
