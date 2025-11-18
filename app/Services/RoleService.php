<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Role Service
 *
 * Handles all role-related business logic including CRUD operations,
 * permission management, and role-user relationships.
 *
 * @package App\Services
 */
class RoleService
{
    /**
     * Create a new RoleService instance.
     *
     * @param \App\Services\AuditLogService $auditLogService
     */
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    /**
     * Create a new role.
     *
     * Automatically generates a slug from the role name if not provided.
     *
     * @param array<string, mixed> $data Role data including name, description, etc.
     * @return \App\Models\Role
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     * @throws \Exception If role creation fails
     */
    public function create(array $data): Role
    {
        $this->validateRoleData($data);

        try {
            DB::beginTransaction();

            // Generate slug if not provided
            if (empty($data['slug'])) {
                $data['slug'] = $this->generateUniqueSlug($data['name']);
            }

            $role = Role::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'level' => $data['level'] ?? null,
                'is_system_role' => $data['is_system_role'] ?? false,
                'guard_name' => $data['guard_name'] ?? config('auth.defaults.guard'),
            ]);

            // Assign permissions if provided
            if (!empty($data['permission_ids'])) {
                $this->assignPermissions($role, $data['permission_ids']);
            }

            $this->auditLogService->log(
                'created',
                $role,
                [],
                $role->toArray()
            );

            DB::commit();

            return $role->fresh(['permissions']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update an existing role.
     *
     * System roles cannot have their is_system_role flag changed to false.
     *
     * @param \App\Models\Role $role The role to update
     * @param array<string, mixed> $data Updated role data
     * @return \App\Models\Role
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     * @throws \InvalidArgumentException If attempting to modify protected fields
     * @throws \Exception If update fails
     */
    public function update(Role $role, array $data): Role
    {
        $this->validateRoleData($data, $role->id);

        // Prevent changing is_system_role from true to false
        if ($role->is_system_role && isset($data['is_system_role']) && !$data['is_system_role']) {
            throw new \InvalidArgumentException('Cannot change a system role to a non-system role.');
        }

        try {
            DB::beginTransaction();

            $oldData = $role->toArray();

            // Update slug if name changed
            if (isset($data['name']) && $data['name'] !== $role->name && empty($data['slug'])) {
                $data['slug'] = $this->generateUniqueSlug($data['name'], $role->id);
            }

            $updateData = [
                'name' => $data['name'] ?? $role->name,
                'slug' => $data['slug'] ?? $role->slug,
                'description' => $data['description'] ?? $role->description,
                'level' => $data['level'] ?? $role->level,
                'guard_name' => $data['guard_name'] ?? $role->guard_name,
            ];

            // Only update is_system_role if explicitly provided and not changing from true to false
            if (isset($data['is_system_role']) && (!$role->is_system_role || $data['is_system_role'])) {
                $updateData['is_system_role'] = $data['is_system_role'];
            }

            $role->update($updateData);

            // Update permissions if provided
            if (isset($data['permission_ids'])) {
                $this->syncPermissions($role, $data['permission_ids']);
            }

            $this->auditLogService->log(
                'updated',
                $role,
                $oldData,
                $role->fresh()->toArray()
            );

            DB::commit();

            return $role->fresh(['permissions']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete a role.
     *
     * System roles cannot be deleted. Users with this role will lose the role assignment.
     *
     * @param \App\Models\Role $role The role to delete
     * @return bool
     *
     * @throws \InvalidArgumentException If attempting to delete a system role
     * @throws \Exception If deletion fails
     */
    public function delete(Role $role): bool
    {
        if ($role->is_system_role) {
            throw new \InvalidArgumentException(
                "Cannot delete system role '{$role->name}'. System roles are protected."
            );
        }

        try {
            DB::beginTransaction();

            $roleData = $role->toArray();
            $userCount = $role->users()->count();

            // Delete the role (this will also detach from users due to foreign key constraints)
            $result = $role->delete();

            $this->auditLogService->log(
                'deleted',
                $role,
                array_merge($roleData, ['users_affected' => $userCount]),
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
     * Assign permissions to a role.
     *
     * This adds permissions without removing existing ones.
     *
     * @param \App\Models\Role $role The role to assign permissions to
     * @param array<int> $permissionIds Array of permission IDs
     * @return void
     *
     * @throws \InvalidArgumentException If no valid permissions found
     * @throws \Exception If permission assignment fails
     */
    public function assignPermissions(Role $role, array $permissionIds): void
    {
        try {
            $permissions = Permission::whereIn('id', $permissionIds)
                ->where('guard_name', $role->guard_name)
                ->get();

            if ($permissions->isEmpty()) {
                throw new \InvalidArgumentException(
                    'No valid permissions found for the provided IDs and guard name.'
                );
            }

            $role->givePermissionTo($permissions);

            $this->auditLogService->log(
                'permissions_assigned',
                $role,
                [],
                [
                    'permission_ids' => $permissionIds,
                    'permission_names' => $permissions->pluck('name')->toArray(),
                ]
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Remove a single permission from a role.
     *
     * @param \App\Models\Role $role The role to remove the permission from
     * @param int $permissionId The permission ID to remove
     * @return void
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If permission not found
     * @throws \Exception If permission removal fails
     */
    public function removePermission(Role $role, int $permissionId): void
    {
        try {
            $permission = Permission::findOrFail($permissionId);

            $role->revokePermissionTo($permission);

            $this->auditLogService->log(
                'permission_removed',
                $role,
                ['permission_id' => $permissionId, 'permission_name' => $permission->name],
                []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Sync all permissions for a role.
     *
     * Replaces all existing permissions with the provided ones.
     *
     * @param \App\Models\Role $role The role to sync permissions for
     * @param array<int> $permissionIds Array of permission IDs
     * @return void
     *
     * @throws \Exception If permission synchronization fails
     */
    public function syncPermissions(Role $role, array $permissionIds): void
    {
        try {
            DB::beginTransaction();

            $oldPermissions = $role->permissions->pluck('id')->toArray();

            $permissions = Permission::whereIn('id', $permissionIds)
                ->where('guard_name', $role->guard_name)
                ->get();

            $role->syncPermissions($permissions);

            $this->auditLogService->log(
                'permissions_synced',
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
     * Get users assigned to a role with optional filters.
     *
     * @param \App\Models\Role $role The role to get users for
     * @param array<string, mixed> $filters Optional filters (status, search, limit)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getRoleUsers(Role $role, array $filters = []): Collection
    {
        $query = $role->users();

        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Search by username, email, or name
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('username', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('first_name', 'LIKE', "%{$search}%")
                    ->orWhere('last_name', 'LIKE', "%{$search}%");
            });
        }

        // Order by created_at
        $query->latest();

        // Apply limit if provided
        if (!empty($filters['limit'])) {
            $query->limit((int) $filters['limit']);
        }

        return $query->get();
    }

    /**
     * Duplicate a role with all its permissions.
     *
     * Creates a new role with the same permissions as the source role.
     * The new role will not be a system role, even if the source is.
     *
     * @param \App\Models\Role $role The role to duplicate
     * @param string $newName The name for the new role
     * @return \App\Models\Role
     *
     * @throws \Illuminate\Validation\ValidationException If new name is invalid
     * @throws \Exception If duplication fails
     */
    public function duplicateRole(Role $role, string $newName): Role
    {
        try {
            DB::beginTransaction();

            // Create new role with same properties
            $newRole = $this->create([
                'name' => $newName,
                'description' => $role->description ? "Copy of {$role->description}" : "Copy of {$role->name}",
                'level' => $role->level,
                'is_system_role' => false, // Copies are never system roles
                'guard_name' => $role->guard_name,
                'permission_ids' => $role->permissions->pluck('id')->toArray(),
            ]);

            $this->auditLogService->log(
                'role_duplicated',
                $newRole,
                [],
                [
                    'source_role_id' => $role->id,
                    'source_role_name' => $role->name,
                    'new_role_name' => $newName,
                ]
            );

            DB::commit();

            return $newRole;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Generate a unique slug for a role.
     *
     * @param string $name The role name
     * @param int|null $excludeId Role ID to exclude from uniqueness check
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
     * @param int|null $excludeId Role ID to exclude from check
     * @return bool
     */
    protected function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $query = Role::where('slug', $slug);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Validate role data.
     *
     * @param array<string, mixed> $data The data to validate
     * @param int|null $roleId The role ID for unique validation (null for create)
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     */
    protected function validateRoleData(array $data, ?int $roleId = null): void
    {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:roles,name' . ($roleId ? ",$roleId" : ''),
            ],
            'slug' => [
                'sometimes',
                'string',
                'max:255',
                'regex:/^[a-z0-9-]+$/',
                'unique:roles,slug' . ($roleId ? ",$roleId" : ''),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_system_role' => ['sometimes', 'boolean'],
            'guard_name' => ['sometimes', 'string', 'max:255'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
