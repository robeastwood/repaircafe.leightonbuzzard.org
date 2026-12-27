<?php

namespace App\Models;

use App\Enums\Attendance;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $venue_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable|null $reminders_sent_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['venue_id', 'starts_at', 'ends_at'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<Venue, $this>
     */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class)->withTrashed();
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<Rsvp, $this>
     */
    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class);
    }

    /**
     * @return HasMany<EventMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(EventMessage::class);
    }

    /**
     * @return BelongsToMany<Item, $this, Booking, 'booking'>
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)
            ->using(Booking::class)
            ->as('booking')
            ->withPivot(['id', 'repairer_id', 'checked_in_at', 'outcome'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this, Rsvp, 'rsvp'>
     */
    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Rsvp::class)
            ->as('rsvp')
            ->withPivot(['id', 'attendance'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this, Rsvp, 'rsvp'>
     */
    public function fixers(): BelongsToMany
    {
        return $this->attendees()->wherePivot('attendance', Attendance::Fixing->value);
    }

    /**
     * @return BelongsToMany<User, $this, Rsvp, 'rsvp'>
     */
    public function helpers(): BelongsToMany
    {
        return $this->attendees()->wherePivot('attendance', Attendance::Helping->value);
    }

    /**
     * The skills offered by the fixers attending this event.
     *
     * @return Builder<Skill>
     */
    public function availableSkills(): Builder
    {
        return Skill::query()
            ->whereHas('users.events', fn (Builder $query) => $query
                ->whereKey($this->getKey())
                ->where('event_user.attendance', Attendance::Fixing))
            ->orderBy('name');
    }

    /**
     * Events that have not finished yet, soonest first.
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('ends_at', '>=', now())->orderBy('starts_at')->orderBy('id');
    }

    public function hasFinished(): bool
    {
        return $this->ends_at->isPast();
    }

    public function checkInHasOpened(): bool
    {
        return now()->gte($this->starts_at->startOfDay());
    }

    public function hasCheckedInItems(): bool
    {
        return $this->bookings()->whereNotNull('checked_in_at')->exists();
    }

    /**
     * Book an item in, once only, and note that its owner is coming.
     */
    public function book(Item $item): Booking
    {
        if ($item->user_id !== null) {
            // Leaves an existing RSVP alone: a fixer may bring their own item.
            $this->rsvps()->firstOrCreate(
                ['user_id' => $item->user_id],
                ['attendance' => Attendance::Visiting],
            );
        }

        return $this->bookings()->firstOrCreate(['item_id' => $item->id]);
    }

    /**
     * Events that are over, latest first.
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function past(Builder $query): void
    {
        $query->where('ends_at', '<', now())->orderByDesc('starts_at')->orderByDesc('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reminders_sent_at' => 'datetime',
        ];
    }
}
