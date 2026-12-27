<?php

namespace App\Models;

use App\Enums\Attendance;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A person attending an event.
 *
 * @property int $id
 * @property int $event_id
 * @property int $user_id
 * @property Attendance $attendance
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Rsvp extends Pivot
{
    protected $table = 'event_user';

    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attendance' => Attendance::class,
        ];
    }
}
