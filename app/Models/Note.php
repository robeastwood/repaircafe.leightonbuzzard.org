<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Carbon\CarbonImmutable;
use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An entry in an item's repair history.
 *
 * @property int $id
 * @property int $item_id
 * @property int|null $user_id
 * @property ItemStatus $status_orig
 * @property ItemStatus $status_new
 * @property string $note
 * @property bool $is_email_due
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['note'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function changedStatus(): bool
    {
        return $this->status_new !== $this->status_orig;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_orig' => ItemStatus::class,
            'status_new' => ItemStatus::class,
            'is_email_due' => 'boolean',
        ];
    }
}
