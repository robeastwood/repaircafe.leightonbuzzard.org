<?php

use App\Mail\ContactMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

function contactMessage(array $overrides = []): array
{
    return [
        'name' => 'Pat Visitor',
        'email' => 'pat@example.com',
        'subject' => 'Can you fix a clock?',
        'message' => "It stopped.\nCan you help?",
        'cf-turnstile-response' => 'token',
        ...$overrides,
    ];
}

it('emails the organisers and replies go to the sender', function () {
    Mail::fake();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
    config(['mail.contact_address' => 'organisers@example.com']);

    $this->post(route('contact.store'), contactMessage())->assertRedirect(route('contact.create'));

    Mail::assertQueued(ContactMessage::class, function (ContactMessage $mail) {
        $mail->assertHasReplyTo('pat@example.com');
        $mail->assertSeeInText('It stopped.');

        return $mail->hasTo('organisers@example.com');
    });
    Http::assertSent(fn ($request) => $request['secret'] === 'test-secret-key' && $request['response'] === 'token');
});

it('sends nothing when the bot check does not pass', function (Closure|array $response, array $overrides) {
    Mail::fake();
    Http::fake(['challenges.cloudflare.com/*' => $response instanceof Closure ? $response : Http::response(...$response)]);

    $this->post(route('contact.store'), contactMessage($overrides))->assertSessionHasErrors('cf-turnstile-response');

    Mail::assertNothingOutgoing();
})->with([
    'rejected token' => [[['success' => false]], []],
    'missing token' => [[['success' => true]], ['cf-turnstile-response' => '']],
    'Cloudflare error' => [[['success' => true], 500], []],
    'Cloudflare unreachable' => [fn () => fn () => throw new ConnectionException('timed out'), []],
]);

it('rejects invalid messages', function (string $field, string $value) {
    Mail::fake();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

    $this->post(route('contact.store'), contactMessage([$field => $value]))->assertSessionHasErrors($field);

    Mail::assertNothingOutgoing();
})->with([
    'no name' => ['name', ''],
    'bad email' => ['email', 'nope'],
    'no message' => ['message', ''],
    'very long message' => ['message', str_repeat('a', 2001)],
]);

it('shows the address to write to', function () {
    $this->get(route('contact.create'))
        ->assertInertia(fn (Assert $page) => $page->where('email', 'repaircafe@leightonbuzzard.org'));
});
