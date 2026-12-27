<?php

test('dates use UK local time so imported event times stay correct', function () {
    expect(config('app.timezone'))->toBe('Europe/London')
        ->and(now()->timezoneName)->toBe('Europe/London');
});
