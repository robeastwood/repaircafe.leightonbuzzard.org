<?php

namespace App\Enums;

enum ItemStatus: string
{
    use HasOptions;

    case Broken = 'broken';
    case Assessed = 'assessed';
    case Fixed = 'fixed';
    case AwaitingParts = 'awaitingparts';
    case Unfixable = 'unfixable';

    public function label(): string
    {
        return match ($this) {
            self::Broken => 'Broken',
            self::Assessed => 'Assessed',
            self::Fixed => 'Fixed',
            self::AwaitingParts => 'Awaiting parts',
            self::Unfixable => 'Unfixable',
        };
    }
}
