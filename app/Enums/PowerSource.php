<?php

namespace App\Enums;

enum PowerSource: string
{
    use HasOptions;

    case None = 'no';
    case Mains = 'mains';
    case Batteries = 'batteries';
    case Other = 'other';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Not powered',
            self::Mains => 'Mains',
            self::Batteries => 'Batteries',
            self::Other => 'Other',
            self::Unknown => 'Not sure',
        };
    }
}
