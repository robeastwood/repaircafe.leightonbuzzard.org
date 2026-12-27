<?php

use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('every page tells the browser to be strict', function (string $url) {
    $response = $this->get($url)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $policy = $response->headers->get('Content-Security-Policy');

    preg_match("/'nonce-([^']+)'/", $policy, $nonce);
    expect($policy)->toContain("frame-ancestors 'none'")
        ->and($policy)->not->toMatch("/script-src[^;]*'unsafe-/")
        // The page's own inline script carries the nonce, or it would not run.
        ->and($response->getContent())->toContain('<script nonce="'.$nonce[1].'">');
})->with(['/', '/login', '/register', '/no-such-page']);

test('each response has its own nonce', function () {
    $nonce = fn () => $this->get('/')->headers->get('Content-Security-Policy');

    expect($nonce())->not->toBe($nonce());
});

test('browsers are told to stay on HTTPS once they use it', function () {
    $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
});

test('errors get a friendly page', function (Closure $request, int $status) {
    $request->call($this)
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', $status));
})->with([
    'unknown address' => [fn () => $this->get('/no-such-page'), 404],
    'missing item' => [fn () => $this->actingAs(User::factory()->create())->get('/items/999'), 404],
    'someone else\'s item' => [fn () => $this->actingAs(User::factory()->create())->get(route('items.show', Item::factory()->create())), 403],
]);

test('a fault shows no details to the public', function () {
    config(['app.debug' => false]);
    Exceptions::fake();
    Route::get('broken', fn () => throw new RuntimeException('secret detail'))->middleware('web');

    $this->get('/broken')
        ->assertStatus(500)
        ->assertDontSee('secret detail')
        ->assertInertia(fn (Assert $page) => $page->component('Error'));
});

test('forms that create accounts or send email are limited per address', function (string $url) {
    foreach (range(1, 10) as $attempt) {
        expect($this->post($url)->getStatusCode())->not->toBe(429);
    }

    $this->post($url)->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post($url)->assertStatus(302);
    // Looking at the form is never limited.
    $this->get('/register')->assertOk();
})->with(['/register', '/forgot-password', '/reset-password']);
