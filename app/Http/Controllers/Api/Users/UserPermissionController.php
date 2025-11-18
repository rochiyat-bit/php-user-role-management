<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * User Permission Controller
 *
 * Manages direct permission assignments for users including listing,
 * assigning, removing, and syncing permissions.
 *
 * @package App\Http\Controllers\Api\Users
 */
class UserPermissionController extends Controller
{
    /**
     * Get all permissions assigned to a user.
     *
     * Includes both direct permissions and permissions inherited from roles.
     *
     * @param User $user The user model instance
     * @return JsonResponse User's permissions collection
     */
    public function index(User $user): JsonResponse
    {
        try {
            // Get direct permissions
            $directPermissions = $user->permissions;

            // Get all permissions (including from roles)
            $allPermissions = $user->getAllPermissions();

            return response()->json([
                'message' => 'User permissions retrieved successfully.',
                'data' => [
                    'direct_permissions' => PermissionResource::collection($directPermissions),
                    'all_permissions' => PermissionResource::collection($allPermissions),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving user permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Assign direct permissions to a user.
     *
     * @param Request $request The HTTP request instance
     * @param User $user The user model instance
     * @return JsonResponse Updated user permissions collection
     *
     * @throws \Exception If permission assignment fails
     */
    public function store(Request $request, User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $request->validate([
                'permissions' => ['required', 'array', 'min:1'],
                'permissions.*' => ['exists:permissions,id'],
            ]);

            $permissionIds = $request->input('permissions');
            $permissions = Permission::whereIn('id', $permissionIds)->get();

            // Assign permissions (keeps existing permissions)
            $user->givePermissionTo($permissions);

            $user->load('permissions');

            DB::commit();

            return response()->json([
                'message' => 'Permissions assigned successfully.',
                'data' => PermissionResource::collection($user->permissions),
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
     * Remove a specific direct permission from a user.
     *
     * @param User $user The user model instance
     * @param Permission $permission The permission model instance
     * @return JsonResponse Success message
     *
     * @throws \Exception If permission removal fails
     */
    public function destroy(User $user, Permission $permission): JsonResponse
    {
        try {
            if (!$user->hasDirectPermission($permission)) {
                return response()->json([
                    'message' => 'User does not have this direct permission.',
                ], 404);
            }

            $user->revokePermissionTo($permission);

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
     * Sync user direct permissions (replaces all existing direct permissions).
     *
     * @param Request $request The HTTP request instance
     * @param User $user The user model instance
     * @return JsonResponse Updated user permissions collection
     *
     * @throws \Exception If permission sync fails
     */
    public function sync(Request $request, User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $request->validate([
                'permissions' => ['required', 'array'],
                'permissions.*' => ['exists:permissions,id'],
            ]);

            $permissionIds = $request->input('permissions');
            $permissions = Permission::whereIn('id', $permissionIds)->get();

            // Sync permissions (replaces all existing direct permissions)
            $user->syncPermissions($permissions);

            $user->load('permissions');

            DB::commit();

            return response()->json([
                'message' => 'Permissions synced successfully.',
                'data' => PermissionResource::collection($user->permissions),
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
