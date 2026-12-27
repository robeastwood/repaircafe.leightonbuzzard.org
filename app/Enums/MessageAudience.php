<?php

namespace App\Enums;

/**
 * Who a message about an event goes to.
 */
enum MessageAudience: string
{
    use HasOptions;

    case Everyone = 'everyone';
    case Visitors = 'visitors';
    case Team = 'team';

    public function label(): string
    {
        return match ($this) {
            self::Everyone => 'Everyone coming',
            self::Visitors => 'Visitors only',
            self::Team => 'Fixers and helpers only',
        };
    }

    /**
     * @return list<Attendance>
     */
    public function attendances(): array
    {
        return match ($this) {
            self::Everyone => Attendance::cases(),
            self::Visitors => [Attendance::Visiting],
            self::Team => [Attendance::Helping, Attendance::Fixing],
        };
    }
}
