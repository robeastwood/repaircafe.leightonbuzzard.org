<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Checks a Cloudflare Turnstile token. If Cloudflare cannot be reached the form
 * is refused, so an outage never opens the door to bots.
 */
class Turnstile implements ValidationRule
{
    /** The field name Cloudflare's widget adds to the form. */
    public const string FIELD = 'cf-turnstile-response';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $passed = Http::asForm()
                ->connectTimeout(3)
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ])
                ->throw()
                ->json('success') === true;
        } catch (ConnectionException|RequestException $exception) {
            report($exception);
            $passed = false;
        }

        if (! $passed) {
            $fail(__('We could not confirm you are human. Please try again.'));
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [self::FIELD => ['bail', 'required', 'string', 'max:2048', new self]];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [self::FIELD.'.required' => __('Please wait for the security check to finish, then try again.')];
    }
}
