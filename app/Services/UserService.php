<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * User Service
 *
 * Handles all user-related business logic including CRUD operations,
 * role and permission management, and user activity tracking.
 *
 * @package App\Services
 */
class UserService
{
    /**
     * Create a new UserService instance.
     *
     * @param \App\Services\AuditLogService $auditLogService
     */
    public function __construct(
        protected AuditLogService $auditLogService
    ) {
    }

    /**
     * Create a new user.
     *
     * Validates the input data and creates a new user record.
     * The password is automatically hashed by the User model mutator.
     *
     * @param array<string, mixed> $data User data including username, email, password, etc.
     * @return \App\Models\User
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     * @throws \Exception If user creation fails
     */
    public function create(array $data): User
    {
        $this->validateUserData($data);

        try {
            DB::beginTransaction();

            $user = User::create([
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'avatar' => $data['avatar'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);

            // Assign roles if provided
            if (!empty($data['role_ids'])) {
                $this->assignRoles($user, $data['role_ids']);
            }

            // Assign direct permissions if provided
            if (!empty($data['permission_ids'])) {
                $this->assignPermissions($user, $data['permission_ids']);
            }

            DB::commit();

            return $user->fresh(['roles', 'permissions']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update an existing user.
     *
     * Updates user information. Password is only updated if provided.
     *
     * @param \App\Models\User $user The user to update
     * @param array<string, mixed> $data Updated user data
     * @return \App\Models\User
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     * @throws \Exception If update fails
     */
    public function update(User $user, array $data): User
    {
        $this->validateUserData($data, $user->id);

        try {
            DB::beginTransaction();

            $updateData = [
                'username' => $data['username'] ?? $user->username,
                'email' => $data['email'] ?? $user->email,
                'first_name' => $data['first_name'] ?? $user->first_name,
                'last_name' => $data['last_name'] ?? $user->last_name,
                'phone' => $data['phone'] ?? $user->phone,
                'avatar' => $data['avatar'] ?? $user->avatar,
                'status' => $data['status'] ?? $user->status,
            ];

            // Only update password if provided
            if (!empty($data['password'])) {
                $updateData['password'] = $data['password'];
            }

            $user->update($updateData);

            // Update roles if provided
            if (isset($data['role_ids'])) {
                $this->syncRoles($user, $data['role_ids']);
            }

            // Update permissions if provided
            if (isset($data['permission_ids'])) {
                $this->syncPermissions($user, $data['permission_ids']);
            }

            DB::commit();

            return $user->fresh(['roles', 'permissions']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Soft delete a user.
     *
     * @param \App\Models\User $user The user to delete
     * @return bool
     *
     * @throws \Exception If deletion fails
     */
    public function delete(User $user): bool
    {
        try {
            DB::beginTransaction();

            $result = $user->delete();

            $this->auditLogService->log(
                'soft_deleted',
                $user,
                ['status' => $user->status],
                ['status' => 'deleted']
            );

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Restore a soft-deleted user.
     *
     * @param \App\Models\User $user The user to restore
     * @return bool
     *
     * @throws \Exception If restoration fails
     */
    public function restore(User $user): bool
    {
        try {
            DB::beginTransaction();

            $result = $user->restore();

            $this->auditLogService->log(
                'restored',
                $user,
                ['status' => 'deleted'],
                ['status' => $user->status]
            );

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Permanently delete a user.
     *
     * This action is irreversible. Use with caution.
     *
     * @param \App\Models\User $user The user to permanently delete
     * @return bool
     *
     * @throws \Exception If deletion fails
     */
    public function forceDelete(User $user): bool
    {
        try {
            DB::beginTransaction();

            // Log before deletion
            $this->auditLogService->log(
                'force_deleted',
                $user,
                $user->toArray(),
                []
            );

            $result = $user->forceDelete();

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Assign multiple roles to a user.
     *
     * This adds roles without removing existing ones.
     *
     * @param \App\Models\User $user The user to assign roles to
     * @param array<int> $roleIds Array of role IDs
     * @return void
     *
     * @throws \Exception If role assignment fails
     */
    public function assignRoles(User $user, array $roleIds): void
    {
        try {
            $roles = Role::whereIn('id', $roleIds)->get();

            if ($roles->isEmpty()) {
                throw new \InvalidArgumentException('No valid roles found for the provided IDs.');
            }

            $user->assignRole($roles);

            $this->auditLogService->log(
                'roles_assigned',
                $user,
                [],
                ['role_ids' => $roleIds, 'role_names' => $roles->pluck('name')->toArray()]
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Remove a single role from a user.
     *
     * @param \App\Models\User $user The user to remove the role from
     * @param int $roleId The role ID to remove
     * @return void
     *
     * @throws \Exception If role removal fails
     */
    public function removeRole(User $user, int $roleId): void
    {
        try {
            $role = Role::findOrFail($roleId);

            $user->removeRole($role);

            $this->auditLogService->log(
                'role_removed',
                $user,
                ['role_id' => $roleId, 'role_name' => $role->name],
                []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Sync all roles for a user.
     *
     * Replaces all existing roles with the provided ones.
     *
     * @param \App\Models\User $user The user to sync roles for
     * @param array<int> $roleIds Array of role IDs
     * @return void
     *
     * @throws \Exception If role synchronization fails
     */
    public function syncRoles(User $user, array $roleIds): void
    {
        try {
            DB::beginTransaction();

            $oldRoles = $user->roles->pluck('id')->toArray();
            $roles = Role::whereIn('id', $roleIds)->get();

            $user->syncRoles($roles);

            $this->auditLogService->log(
                'roles_synced',
                $user,
                ['role_ids' => $oldRoles],
                ['role_ids' => $roleIds, 'role_names' => $roles->pluck('name')->toArray()]
            );

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Assign direct permissions to a user.
     *
     * These are permissions assigned directly to the user, not through roles.
     *
     * @param \App\Models\User $user The user to assign permissions to
     * @param array<int> $permissionIds Array of permission IDs
     * @return void
     *
     * @throws \Exception If permission assignment fails
     */
    public function assignPermissions(User $user, array $permissionIds): void
    {
        try {
            $permissions = Permission::whereIn('id', $permissionIds)->get();

            if ($permissions->isEmpty()) {
                throw new \InvalidArgumentException('No valid permissions found for the provided IDs.');
            }

            $user->givePermissionTo($permissions);

            $this->auditLogService->log(
                'permissions_assigned',
                $user,
                [],
                ['permission_ids' => $permissionIds, 'permission_names' => $permissions->pluck('name')->toArray()]
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Remove a single direct permission from a user.
     *
     * @param \App\Models\User $user The user to remove the permission from
     * @param int $permissionId The permission ID to remove
     * @return void
     *
     * @throws \Exception If permission removal fails
     */
    public function removePermission(User $user, int $permissionId): void
    {
        try {
            $permission = Permission::findOrFail($permissionId);

            $user->revokePermissionTo($permission);

            $this->auditLogService->log(
                'permission_removed',
                $user,
                ['permission_id' => $permissionId, 'permission_name' => $permission->name],
                []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Sync all direct permissions for a user.
     *
     * Replaces all existing direct permissions with the provided ones.
     * Does not affect permissions inherited from roles.
     *
     * @param \App\Models\User $user The user to sync permissions for
     * @param array<int> $permissionIds Array of permission IDs
     * @return void
     *
     * @throws \Exception If permission synchronization fails
     */
    public function syncPermissions(User $user, array $permissionIds): void
    {
        try {
            DB::beginTransaction();

            $oldPermissions = $user->permissions->pluck('id')->toArray();
            $permissions = Permission::whereIn('id', $permissionIds)->get();

            $user->syncPermissions($permissions);

            $this->auditLogService->log(
                'permissions_synced',
                $user,
                ['permission_ids' => $oldPermissions],
                ['permission_ids' => $permissionIds, 'permission_names' => $permissions->pluck('name')->toArray()]
            );

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Change user status.
     *
     * Valid statuses: active, inactive, suspended, banned
     *
     * @param \App\Models\User $user The user to update
     * @param string $status The new status
     * @return \App\Models\User
     *
     * @throws \InvalidArgumentException If status is invalid
     * @throws \Exception If status update fails
     */
    public function changeStatus(User $user, string $status): User
    {
        $validStatuses = ['active', 'inactive', 'suspended', 'banned'];

        if (!in_array($status, $validStatuses, true)) {
            throw new \InvalidArgumentException(
                "Invalid status. Must be one of: " . implode(', ', $validStatuses)
            );
        }

        try {
            DB::beginTransaction();

            $oldStatus = $user->status;
            $user->update(['status' => $status]);

            $this->auditLogService->log(
                'status_changed',
                $user,
                ['status' => $oldStatus],
                ['status' => $status]
            );

            DB::commit();

            return $user->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update user's last login timestamp and IP address.
     *
     * @param \App\Models\User $user The user who logged in
     * @return void
     *
     * @throws \Exception If update fails
     */
    public function updateLastLogin(User $user): void
    {
        try {
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ]);

            // Create user activity record
            UserActivity::create([
                'user_id' => $user->id,
                'activity_type' => 'login',
                'description' => 'User logged in',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Get user activities with optional filters.
     *
     * @param \App\Models\User $user The user to get activities for
     * @param array<string, mixed> $filters Optional filters (activity_type, date_from, date_to)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserActivities(User $user, array $filters = []): Collection
    {
        $query = $user->activities()->latest();

        if (!empty($filters['activity_type'])) {
            $query->where('activity_type', $filters['activity_type']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        if (!empty($filters['limit'])) {
            $query->limit((int) $filters['limit']);
        }

        return $query->get();
    }

    /**
     * Get all permissions for a user (both from roles and direct permissions).
     *
     * @param \App\Models\User $user The user to get permissions for
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAllPermissions(User $user): Collection
    {
        return $user->getAllPermissions();
    }

    /**
     * Validate user data.
     *
     * @param array<string, mixed> $data The data to validate
     * @param int|null $userId The user ID for unique validation (null for create)
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException If validation fails
     */
    protected function validateUserData(array $data, ?int $userId = null): void
    {
        $rules = [
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9_-]+$/',
                'unique:users,username' . ($userId ? ",$userId" : ''),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email' . ($userId ? ",$userId" : ''),
            ],
            'password' => [
                $userId ? 'sometimes' : 'required',
                'string',
                'min:8',
            ],
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'avatar' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,inactive,suspended,banned'],
            'role_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];

        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
