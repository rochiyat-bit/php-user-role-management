<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Permission Service
 *
 * Handles all permission-related business logic including CRUD operations,
 * grouping, and permission-role relationships.
 *
 * @package App\Services
 */
class PermissionService
{
    /**
     * Create a new PermissionService instance.
     *
     * @param \App\Services\AuditLogService $auditLogService
     */
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    /**
     * Create a new permission.
     *
     * Automatically generates a slug from the permission name if not provided.
     *
     * @param array<string, mixed> $data Permission data including name, description, group_name, etc.
     * @return \App\Models\Permission
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     * @throws \Exception If permission creation fails
     */
    public function create(array $data): Permission
    {
        $this->validatePermissionData($data);

        try {
            DB::beginTransaction();

            // Generate slug if not provided
            if (empty($data['slug'])) {
                $data['slug'] = $this->generateUniqueSlug($data['name']);
            }

            $permission = Permission::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'group_name' => $data['group_name'] ?? null,
                'guard_name' => $data['guard_name'] ?? config('auth.defaults.guard'),
            ]);

            $this->auditLogService->log(
                'created',
                $permission,
                [],
                $permission->toArray()
            );

            DB::commit();

            return $permission->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update an existing permission.
     *
     * @param \App\Models\Permission $permission The permission to update
     * @param array<string, mixed> $data Updated permission data
     * @return \App\Models\Permission
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     * @throws \Exception If update fails
     */
    public function update(Permission $permission, array $data): Permission
    {
        $this->validatePermissionData($data, $permission->id);

        try {
            DB::beginTransaction();

            $oldData = $permission->toArray();

            // Update slug if name changed
            if (isset($data['name']) && $data['name'] !== $permission->name && empty($data['slug'])) {
                $data['slug'] = $this->generateUniqueSlug($data['name'], $permission->id);
            }

            $updateData = [
                'name' => $data['name'] ?? $permission->name,
                'slug' => $data['slug'] ?? $permission->slug,
                'description' => $data['description'] ?? $permission->description,
                'group_name' => $data['group_name'] ?? $permission->group_name,
                'guard_name' => $data['guard_name'] ?? $permission->guard_name,
            ];

            $permission->update($updateData);

            $this->auditLogService->log(
                'updated',
                $permission,
                $oldData,
                $permission->fresh()->toArray()
            );

            DB::commit();

            return $permission->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete a permission.
     *
     * Removes the permission from all roles and users.
     *
     * @param \App\Models\Permission $permission The permission to delete
     * @return bool
     *
     * @throws \Exception If deletion fails
     */
    public function delete(Permission $permission): bool
    {
        try {
            DB::beginTransaction();

            $permissionData = $permission->toArray();
            $roleCount = $permission->roles()->count();
            $userCount = $permission->users()->count();

            // Delete the permission (this will also detach from roles and users)
            $result = $permission->delete();

            $this->auditLogService->log(
                'deleted',
                $permission,
                array_merge($permissionData, [
                    'roles_affected' => $roleCount,
                    'users_affected' => $userCount,
                ]),
                []
            );

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get permissions grouped by their group name.
     *
     * Returns a collection where each item contains a group name and its permissions.
     *
     * @param string|null $guardName Optional guard name filter (defaults to default guard)
     * @return \Illuminate\Support\Collection
     */
    public function getGroupedPermissions(?string $guardName = null): Collection
    {
        $guardName = $guardName ?? config('auth.defaults.guard');

        return Permission::where('guard_name', $guardName)
            ->orderBy('group_name')
            ->orderBy('name')
            ->get()
            ->groupBy('group_name')
            ->map(function (Collection $permissions, string $groupName) {
                return [
                    'group' => $groupName ?: 'Uncategorized',
                    'count' => $permissions->count(),
                    'permissions' => $permissions->map(function (Permission $permission) {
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

    /**
     * Get all permissions for a specific group.
     *
     * @param string $groupName The group name to filter by
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPermissionsByGroup(string $groupName): Collection
    {
        return Permission::where('group_name', $groupName)
            ->orderBy('name')
            ->get();
    }

    /**
     * Sync permissions to a role.
     *
     * This is a convenience method that delegates to RoleService.
     * It replaces all existing permissions for the role with the provided ones.
     *
     * @param \App\Models\Role $role The role to sync permissions for
     * @param array<int> $permissionIds Array of permission IDs
     * @return void
     *
     * @throws \Exception If synchronization fails
     */
    public function syncPermissionsToRole(Role $role, array $permissionIds): void
    {
        try {
            DB::beginTransaction();

            $oldPermissions = $role->permissions->pluck('id')->toArray();

            $permissions = Permission::whereIn('id', $permissionIds)
                ->where('guard_name', $role->guard_name)
                ->get();

            $role->syncPermissions($permissions);

            $this->auditLogService->log(
                'role_permissions_synced',
                $role,
                ['permission_ids' => $oldPermissions],
                [
                    'permission_ids' => $permissionIds,
                    'permission_names' => $permissions->pluck('name')->toArray(),
                ]
            );

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get all permissions with their assigned roles count.
     *
     * Useful for administrative dashboards.
     *
     * @param string|null $guardName Optional guard name filter
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPermissionsWithRoleCount(?string $guardName = null): Collection
    {
        $guardName = $guardName ?? config('auth.defaults.guard');

        return Permission::where('guard_name', $guardName)
            ->withCount('roles')
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Get all permissions with their assigned users count.
     *
     * Includes both direct user assignments and role-based assignments.
     *
     * @param string|null $guardName Optional guard name filter
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPermissionsWithUserCount(?string $guardName = null): Collection
    {
        $guardName = $guardName ?? config('auth.defaults.guard');

        return Permission::where('guard_name', $guardName)
            ->withCount('users')
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Bulk create permissions from an array.
     *
     * Useful for seeding or importing permissions.
     *
     * @param array<array<string, mixed>> $permissionsData Array of permission data arrays
     * @return \Illuminate\Support\Collection Collection of created permissions
     *
     * @throws \Illuminate\Validation\ValidationException If any validation fails
     * @throws \Exception If creation fails
     */
    public function bulkCreate(array $permissionsData): Collection
    {
        try {
            DB::beginTransaction();

            $createdPermissions = collect();

            foreach ($permissionsData as $permissionData) {
                $permission = $this->create($permissionData);
                $createdPermissions->push($permission);
            }

            DB::commit();

            return $createdPermissions;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Search permissions by name or description.
     *
     * @param string $searchTerm The search term
     * @param string|null $guardName Optional guard name filter
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function search(string $searchTerm, ?string $guardName = null): Collection
    {
        $guardName = $guardName ?? config('auth.defaults.guard');

        return Permission::where('guard_name', $guardName)
            ->where(function ($query) use ($searchTerm) {
                $query->where('name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('slug', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('group_name', 'LIKE', "%{$searchTerm}%");
            })
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Get all unique group names.
     *
     * @param string|null $guardName Optional guard name filter
     * @return \Illuminate\Support\Collection
     */
    public function getAllGroups(?string $guardName = null): Collection
    {
        $guardName = $guardName ?? config('auth.defaults.guard');

        return Permission::where('guard_name', $guardName)
            ->whereNotNull('group_name')
            ->distinct()
            ->pluck('group_name')
            ->sort()
            ->values();
    }

    /**
     * Generate a unique slug for a permission.
     *
     * @param string $name The permission name
     * @param int|null $excludeId Permission ID to exclude from uniqueness check
     * @return string
     */
    protected function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $excludeId)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if a slug already exists.
     *
     * @param string $slug The slug to check
     * @param int|null $excludeId Permission ID to exclude from check
     * @return bool
     */
    protected function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $query = Permission::where('slug', $slug);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Validate permission data.
     *
     * @param array<string, mixed> $data The data to validate
     * @param int|null $permissionId The permission ID for unique validation (null for create)
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     */
    protected function validatePermissionData(array $data, ?int $permissionId = null): void
    {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:permissions,name' . ($permissionId ? ",$permissionId" : ''),
            ],
            'slug' => [
                'sometimes',
                'string',
                'max:255',
                'regex:/^[a-z0-9-]+$/',
                'unique:permissions,slug' . ($permissionId ? ",$permissionId" : ''),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'group_name' => ['nullable', 'string', 'max:255'],
            'guard_name' => ['sometimes', 'string', 'max:255'],
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
