<?php

namespace App\Models;

use App\Enums\ItemStatus;
use App\Enums\Permission;
use App\Enums\PowerSource;
use Carbon\CarbonImmutable;
use Database\Factories\ItemFactory;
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
 * @property int|null $user_id
 * @property string|null $visitor_name
 * @property int $category_id
 * @property ItemStatus $status
 * @property PowerSource $powered
 * @property string $description
 * @property string $issue
 * @property CarbonImmutable|null $disclaimer_accepted_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['category_id', 'powered', 'description', 'issue'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => ItemStatus::Broken->value,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return BelongsToMany<Event, $this, Booking, 'booking'>
     */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class)
            ->using(Booking::class)
            ->as('booking')
            ->withPivot(['id', 'repairer_id', 'checked_in_at', 'outcome'])
            ->withTimestamps();
    }

    /**
     * Limit to the items this person may see.
     *
     * @param  Builder<Item>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->cannot(Permission::ViewAnyItem)) {
            $query->whereBelongsTo($user);
        }
    }

    /**
     * Items there may still be a reason to bring to an event.
     *
     * @param  Builder<Item>  $query
     */
    #[Scope]
    protected function needingRepair(Builder $query): void
    {
        $query->whereNotIn('status', [ItemStatus::Fixed, ItemStatus::Unfixable]);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Who brought it, if known. For people who help at events only.
     */
    public function ownerName(): ?string
    {
        return $this->user->name ?? $this->visitor_name;
    }

    public function hasBeenCheckedIn(): bool
    {
        return $this->bookings()->whereNotNull('checked_in_at')->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'powered' => PowerSource::class,
            'disclaimer_accepted_at' => 'datetime',
        ];
    }
}
