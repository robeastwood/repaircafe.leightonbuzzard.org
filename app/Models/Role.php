<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $is_system
 * @property bool $is_open_to_applications
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /**
     * Names of the roles created on first install. Admins may rename or remove
     * all but the system role, so only use these when creating or importing.
     */
    public const string ADMIN = 'Admin';

    public const string FIXER = 'Fixer';

    public const string VOLUNTEER = 'Volunteer';

    /**
     * @return HasMany<RoleApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(RoleApplication::class);
    }

    /**
     * @param  Builder<Role>  $query
     */
    #[Scope]
    protected function openToApplications(Builder $query): void
    {
        $query->where('is_open_to_applications', true);
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return array_values($this->permissions->pluck('name')->all());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_open_to_applications' => 'boolean',
        ];
    }
}
