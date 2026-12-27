<?php

namespace App\Enums;

enum Attendance: string
{
    case Visiting = 'visiting';
    case Helping = 'helping';
    case Fixing = 'fixing';

    public function label(): string
    {
        return match ($this) {
            self::Visiting => 'Visiting',
            self::Helping => 'Helping',
            self::Fixing => 'Fixing',
        };
    }

    /**
     * The permission needed to attend in this capacity, if any.
     */
    public function requiredPermission(): ?Permission
    {
        return match ($this) {
            self::Visiting => null,
            self::Helping => Permission::HelpAtEvents,
            self::Fixing => Permission::FixAtEvents,
        };
    }
}
