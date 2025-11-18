<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Permission Model
 *
 * Represents a permission in the role-based access control system.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $group_name
 * @property string $guard_name
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection|\Spatie\Permission\Models\Role[] $roles
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\User[] $users
 *
 * @method static \Illuminate\Database\Eloquent\Builder byGroup(string $group)
 * @method static \Illuminate\Database\Eloquent\Builder grouped()
 */
class Permission extends SpatiePermission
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
        'group_name',
        'guard_name',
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

        static::creating(function (Permission $permission): void {
            if (empty($permission->slug)) {
                $permission->slug = Str::slug($permission->name);
            }
        });

        static::updating(function (Permission $permission): void {
            if ($permission->isDirty('name') && empty($permission->slug)) {
                $permission->slug = Str::slug($permission->name);
            }
        });
    }

    /**
     * Scope a query to only include permissions from a specific group.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $group
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByGroup(Builder $query, string $group): Builder
    {
        return $query->where('group_name', $group);
    }

    /**
     * Scope a query to order permissions by group.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeGrouped(Builder $query): Builder
    {
        return $query->orderBy('group_name')->orderBy('name');
    }

    /**
     * Get all permissions grouped by their group name.
     *
     * @param string|null $guardName
     * @return \Illuminate\Support\Collection
     */
    public static function getGroupedPermissions(?string $guardName = null): Collection
    {
        $guardName = $guardName ?? config('auth.defaults.guard');

        return static::query()
            ->where('guard_name', $guardName)
            ->orderBy('group_name')
            ->orderBy('name')
            ->get()
            ->groupBy('group_name')
            ->map(function (Collection $permissions, string $groupName): array {
                return [
                    'group' => $groupName ?: 'Uncategorized',
                    'permissions' => $permissions->map(function (Permission $permission): array {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'slug' => $permission->slug,
                            'description' => $permission->description,
                        ];
                    })->values()->all(),
                ];
            })
            ->values();
    }
}
