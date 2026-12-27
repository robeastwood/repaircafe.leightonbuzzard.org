<?php

namespace App\Actions\Bookings;

use App\Actions\Access\SecureUnconfirmedAccount;
use App\Actions\Items\CreateItem;
use App\Models\Event;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckInWalkIn
{
    public function __construct(
        private CreateItem $createItem,
        private CheckInItem $checkInItem,
        private SecureUnconfirmedAccount $secureAccount,
    ) {}

    /**
     * Add and check in an item that was not registered beforehand.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(Event $event, array $attributes, ?User $visitor, ?string $name = null, ?string $email = null): Item
    {
        return DB::transaction(function () use ($event, $attributes, $visitor, $name, $email) {
            if ($visitor === null && $email !== null) {
                $visitor = User::query()->firstOrCreate(
                    ['email' => Str::lower($email)],
                    ['name' => $name, 'password' => Str::password(40)],
                );
            }

            // Once is enough: after that nobody can log in without the invitation.
            if ($visitor !== null && ! $visitor->hasVerifiedEmail() && $visitor->invited_at === null) {
                $this->secureAccount->invite($visitor);
            }

            $item = $this->createItem->handle($visitor, $attributes, visitorName: $visitor === null ? $name : null);

            $this->checkInItem->handle($item, $event);

            return $item;
        });
    }
}
