<?php

namespace App\Models;

use App\Enums\MessageAudience;
use Carbon\CarbonImmutable;
use Database\Factories\EventMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An email an organiser sent to the people coming to an event.
 *
 * @property int $id
 * @property int $event_id
 * @property int|null $user_id
 * @property MessageAudience $audience
 * @property string $subject
 * @property string $body
 * @property int $recipients_count
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['audience', 'subject', 'body'])]
class EventMessage extends Model
{
    /** @use HasFactory<EventMessageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['audience' => MessageAudience::class];
    }
}
