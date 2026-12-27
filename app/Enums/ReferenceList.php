<?php

namespace App\Enums;

use App\Models\Category;
use App\Models\Skill;
use App\Models\Venue;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The lists that admins maintain and everything else refers to.
 */
enum ReferenceList: string
{
    case Venues = 'venues';
    case Categories = 'categories';
    case Skills = 'skills';

    /**
     * @return class-string<Venue|Category|Skill>
     */
    public function model(): string
    {
        return match ($this) {
            self::Venues => Venue::class,
            self::Categories => Category::class,
            self::Skills => Skill::class,
        };
    }

    /**
     * What to count to show how much an entry is used.
     */
    public function usedBy(): string
    {
        return match ($this) {
            self::Venues => 'events',
            self::Categories => 'items',
            self::Skills => 'users',
        };
    }

    /**
     * Whether removing an entry keeps it for old records, so it can come back.
     */
    public function keepsRemoved(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($this->model()), true);
    }
}
