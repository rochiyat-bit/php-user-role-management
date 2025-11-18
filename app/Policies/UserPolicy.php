<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * User Policy
 *
 * Handles authorization logic for User model operations.
 * Implements comprehensive permission checks for RBAC system.
 *
 * @package App\Policies
 */
class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any users.
     *
     * Checks if the authenticated user has the 'users.view' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @return bool True if user has permission, false otherwise
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('users.view');
    }

    /**
     * Determine whether the user can view the model.
     *
     * Users can view:
     * - Any user if they have 'users.view' permission
     * - Their own profile
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\User $model The user being viewed
     * @return bool True if user has permission, false otherwise
     */
    public function view(User $user, User $model): bool
    {
        // Allow viewing own profile
        if ($user->id === $model->id) {
            return true;
        }

        // Check for users.view permission
        return $user->hasPermissionTo('users.view');
    }

    /**
     * Determine whether the user can create users.
     *
     * Checks if the authenticated user has the 'users.create' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @return bool True if user has permission, false otherwise
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('users.create');
    }

    /**
     * Determine whether the user can update the model.
     *
     * Users can update:
     * - Any user if they have 'users.update' permission
     * - Their own profile (with limited fields)
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\User $model The user being updated
     * @return bool True if user has permission, false otherwise
     */
    public function update(User $user, User $model): bool
    {
        // Allow updating own profile (controllers should restrict fields for self-update)
        if ($user->id === $model->id) {
            return true;
        }

        // Check for users.update permission
        return $user->hasPermissionTo('users.update');
    }

    /**
     * Determine whether the user can delete the model.
     *
     * Prevents:
     * - Self-deletion
     * - Deleting users with higher role levels
     * - Deletion without proper permission
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\User $model The user being deleted
     * @return bool True if user has permission, false otherwise
     */
    public function delete(User $user, User $model): bool
    {
        // Prevent self-deletion
        if ($user->id === $model->id) {
            return false;
        }

        // Check for users.delete permission
        if (!$user->hasPermissionTo('users.delete')) {
            return false;
        }

        // Prevent deleting users with higher-level roles
        $userMaxLevel = $this->getUserMaxRoleLevel($user);
        $modelMaxLevel = $this->getUserMaxRoleLevel($model);

        if ($modelMaxLevel !== null && $userMaxLevel !== null && $modelMaxLevel >= $userMaxLevel) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can restore the model.
     *
     * Checks if the authenticated user has the 'users.restore' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\User $model The user being restored
     * @return bool True if user has permission, false otherwise
     */
    public function restore(User $user, User $model): bool
    {
        return $user->hasPermissionTo('users.restore');
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * Checks if the authenticated user has the 'users.force-delete' permission.
     * This is a destructive operation that cannot be undone.
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\User $model The user being force deleted
     * @return bool True if user has permission, false otherwise
     */
    public function forceDelete(User $user, User $model): bool
    {
        // Prevent self-deletion
        if ($user->id === $model->id) {
            return false;
        }

        return $user->hasPermissionTo('users.force-delete');
    }

    /**
     * Determine whether the user can assign roles to the model.
     *
     * Checks if the authenticated user has the 'roles.assign' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\User $model The user receiving role assignment
     * @return bool True if user has permission, false otherwise
     */
    public function assignRoles(User $user, User $model): bool
    {
        return $user->hasPermissionTo('roles.assign');
    }

    /**
     * Determine whether the user can assign permissions to the model.
     *
     * Checks if the authenticated user has the 'permissions.assign' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\User $model The user receiving permission assignment
     * @return bool True if user has permission, false otherwise
     */
    public function assignPermissions(User $user, User $model): bool
    {
        return $user->hasPermissionTo('permissions.assign');
    }

    /**
     * Get the maximum role level for a user.
     *
     * Returns the highest level value from all roles assigned to the user.
     * Higher numbers indicate higher privilege levels.
     *
     * @param \App\Models\User $user The user to check
     * @return int|null The maximum role level or null if no roles with levels
     */
    protected function getUserMaxRoleLevel(User $user): ?int
    {
        return $user->roles()
            ->whereNotNull('level')
            ->max('level');
    }
}
