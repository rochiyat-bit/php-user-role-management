<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Role Model
 *
 * Represents a role in the role-based access control system.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int|null $level
 * @property bool $is_system_role
 * @property string $guard_name
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection|\Spatie\Permission\Models\Permission[] $permissions
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\User[] $users
 *
 * @method static \Illuminate\Database\Eloquent\Builder systemRoles()
 * @method static \Illuminate\Database\Eloquent\Builder customRoles()
 */
class Role extends SpatieRole
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'level',
        'is_system_role',
        'guard_name',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_system_role' => 'boolean',
        'level' => 'integer',
    ];

    /**
     * Boot the model.
     *
     * Automatically generates a slug from the name.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Role $role): void {
            if (empty($role->slug)) {
                $role->slug = Str::slug($role->name);
            }
        });

        static::updating(function (Role $role): void {
            if ($role->isDirty('name') && empty($role->slug)) {
                $role->slug = Str::slug($role->name);
            }
        });
    }

    /**
     * Scope a query to only include system roles.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSystemRoles(Builder $query): Builder
    {
        return $query->where('is_system_role', true);
    }

    /**
     * Scope a query to only include custom (non-system) roles.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCustomRoles(Builder $query): Builder
    {
        return $query->where('is_system_role', false);
    }

    /**
     * Give permission(s) to the role.
     *
     * @param mixed ...$permissions
     * @return $this
     */
    public function givePermissionTo(...$permissions): static
    {
        parent::givePermissionTo($permissions);

        return $this;
    }

    /**
     * Revoke permission(s) from the role.
     *
     * @param mixed ...$permissions
     * @return $this
     */
    public function revokePermissionTo(...$permissions): static
    {
        parent::revokePermissionTo($permissions);

        return $this;
    }

    /**
     * Sync permissions for the role.
     *
     * @param mixed ...$permissions
     * @return $this
     */
    public function syncPermissions(...$permissions): static
    {
        parent::syncPermissions($permissions);

        return $this;
    }

    /**
     * Check if the role has a specific permission.
     *
     * @param string|\Spatie\Permission\Contracts\Permission $permission
     * @return bool
     */
    public function hasPermission($permission): bool
    {
        return $this->hasPermissionTo($permission);
    }
}
