<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Role Policy
 *
 * Handles authorization logic for Role model operations.
 * Implements permission checks and protects system roles from modification.
 *
 * @package App\Policies
 */
class RolePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any roles.
     *
     * Checks if the authenticated user has the 'roles.view' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @return bool True if user has permission, false otherwise
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('roles.view');
    }

    /**
     * Determine whether the user can view the role.
     *
     * Checks if the authenticated user has the 'roles.view' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\Role $role The role being viewed
     * @return bool True if user has permission, false otherwise
     */
    public function view(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.view');
    }

    /**
     * Determine whether the user can create roles.
     *
     * Checks if the authenticated user has the 'roles.create' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @return bool True if user has permission, false otherwise
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('roles.create');
    }

    /**
     * Determine whether the user can update the role.
     *
     * Prevents:
     * - Editing system roles (protected roles like super-admin, admin)
     * - Updates without proper permission
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\Role $role The role being updated
     * @return bool True if user has permission, false otherwise
     */
    public function update(User $user, Role $role): bool
    {
        // Prevent editing system roles
        if ($role->is_system_role) {
            return false;
        }

        // Check for roles.update permission
        return $user->hasPermissionTo('roles.update');
    }

    /**
     * Determine whether the user can delete the role.
     *
     * Prevents:
     * - Deleting system roles (protected roles like super-admin, admin)
     * - Deletion without proper permission
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\Role $role The role being deleted
     * @return bool True if user has permission, false otherwise
     */
    public function delete(User $user, Role $role): bool
    {
        // Prevent deleting system roles
        if ($role->is_system_role) {
            return false;
        }

        // Check for roles.delete permission
        return $user->hasPermissionTo('roles.delete');
    }

    /**
     * Determine whether the user can assign permissions to the role.
     *
     * Checks if the authenticated user has the 'roles.assign-permissions' permission.
     *
     * @param \App\Models\User $user The authenticated user
     * @param \App\Models\Role $role The role receiving permission assignment
     * @return bool True if user has permission, false otherwise
     */
    public function assignPermissions(User $user, Role $role): bool
    {
        return $user->hasPermissionTo('roles.assign-permissions');
    }
}
