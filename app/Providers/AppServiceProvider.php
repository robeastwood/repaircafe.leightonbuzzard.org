<?php

namespace App\Providers;

use App\Actions\Access\SecureUnconfirmedAccount;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // So that `composer run dev` sends reminders and repair updates too.
        DevCommands::artisan('schedule:work', 'scheduler');

        // Resetting a password by email proves the address just as well as the
        // confirmation link does.
        Event::listen(function (PasswordReset $event) {
            if ($event->user instanceof MustVerifyEmail && ! $event->user->hasVerifiedEmail()) {
                if ($event->user instanceof User) {
                    app(SecureUnconfirmedAccount::class)->removeOtherWaysIn($event->user);
                }

                $event->user->markEmailAsVerified();
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        JsonResource::withoutWrapping();

        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(10)->uncompromised()
            : null,
        );
    }
}
