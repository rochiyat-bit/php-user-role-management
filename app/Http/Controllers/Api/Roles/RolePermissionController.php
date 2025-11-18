<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Roles;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Role Permission Controller
 *
 * Manages permission assignments for roles including listing, assigning,
 * removing, and syncing permissions.
 *
 * @package App\Http\Controllers\Api\Roles
 */
class RolePermissionController extends Controller
{
    /**
     * Get all permissions assigned to a role.
     *
     * @param Role $role The role model instance
     * @return JsonResponse Role's permissions collection
     */
    public function index(Role $role): JsonResponse
    {
        try {
            $permissions = $role->permissions;

            return response()->json([
                'message' => 'Role permissions retrieved successfully.',
                'data' => PermissionResource::collection($permissions),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving role permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Assign permissions to a role.
     *
     * @param Request $request The HTTP request instance
     * @param Role $role The role model instance
     * @return JsonResponse Updated role permissions collection
     *
     * @throws \Exception If permission assignment fails
     */
    public function store(Request $request, Role $role): JsonResponse
    {
        DB::beginTransaction();

        try {
            // Prevent modifying system roles
            if ($role->is_system_role) {
                return response()->json([
                    'message' => 'System roles cannot be modified.',
                ], 403);
            }

            $request->validate([
                'permissions' => ['required', 'array', 'min:1'],
                'permissions.*' => ['exists:permissions,id'],
            ]);

            $permissionIds = $request->input('permissions');
            $permissions = Permission::whereIn('id', $permissionIds)->get();

            // Assign permissions (keeps existing permissions)
            $role->givePermissionTo($permissions);

            $role->load('permissions');

            DB::commit();

            return response()->json([
                'message' => 'Permissions assigned successfully.',
                'data' => PermissionResource::collection($role->permissions),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while assigning permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Remove a specific permission from a role.
     *
     * @param Role $role The role model instance
     * @param Permission $permission The permission model instance
     * @return JsonResponse Success message
     *
     * @throws \Exception If permission removal fails
     */
    public function destroy(Role $role, Permission $permission): JsonResponse
    {
        try {
            // Prevent modifying system roles
            if ($role->is_system_role) {
                return response()->json([
                    'message' => 'System roles cannot be modified.',
                ], 403);
            }

            if (!$role->hasPermissionTo($permission)) {
                return response()->json([
                    'message' => 'Role does not have this permission.',
                ], 404);
            }

            $role->revokePermissionTo($permission);

            return response()->json([
                'message' => 'Permission removed successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while removing permission.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Sync role permissions (replaces all existing permissions).
     *
     * @param Request $request The HTTP request instance
     * @param Role $role The role model instance
     * @return JsonResponse Updated role permissions collection
     *
     * @throws \Exception If permission sync fails
     */
    public function sync(Request $request, Role $role): JsonResponse
    {
        DB::beginTransaction();

        try {
            // Prevent modifying system roles
            if ($role->is_system_role) {
                return response()->json([
                    'message' => 'System roles cannot be modified.',
                ], 403);
            }

            $request->validate([
                'permissions' => ['required', 'array'],
                'permissions.*' => ['exists:permissions,id'],
            ]);

            $permissionIds = $request->input('permissions');
            $permissions = Permission::whereIn('id', $permissionIds)->get();

            // Sync permissions (replaces all existing permissions)
            $role->syncPermissions($permissions);

            $role->load('permissions');

            DB::commit();

            return response()->json([
                'message' => 'Permissions synced successfully.',
                'data' => PermissionResource::collection($role->permissions),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while syncing permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
