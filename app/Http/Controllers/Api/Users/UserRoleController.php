<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * User Role Controller
 *
 * Manages role assignments for users including listing, assigning,
 * removing, and syncing roles.
 *
 * @package App\Http\Controllers\Api\Users
 */
class UserRoleController extends Controller
{
    /**
     * Get all roles assigned to a user.
     *
     * @param User $user The user model instance
     * @return JsonResponse User's roles collection
     */
    public function index(User $user): JsonResponse
    {
        try {
            $roles = $user->roles()->with('permissions')->get();

            return response()->json([
                'message' => 'User roles retrieved successfully.',
                'data' => RoleResource::collection($roles),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving user roles.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Assign roles to a user.
     *
     * @param Request $request The HTTP request instance
     * @param User $user The user model instance
     * @return JsonResponse Updated user roles collection
     *
     * @throws \Exception If role assignment fails
     */
    public function store(Request $request, User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $request->validate([
                'roles' => ['required', 'array', 'min:1'],
                'roles.*' => ['exists:roles,id'],
            ]);

            $roleIds = $request->input('roles');
            $roles = Role::whereIn('id', $roleIds)->get();

            // Assign roles (keeps existing roles)
            $user->assignRole($roles);

            $user->load('roles.permissions');

            DB::commit();

            return response()->json([
                'message' => 'Roles assigned successfully.',
                'data' => RoleResource::collection($user->roles),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while assigning roles.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Remove a specific role from a user.
     *
     * @param User $user The user model instance
     * @param Role $role The role model instance
     * @return JsonResponse Success message
     *
     * @throws \Exception If role removal fails
     */
    public function destroy(User $user, Role $role): JsonResponse
    {
        try {
            if (!$user->hasRole($role)) {
                return response()->json([
                    'message' => 'User does not have this role.',
                ], 404);
            }

            $user->removeRole($role);

            return response()->json([
                'message' => 'Role removed successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while removing role.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Sync user roles (replaces all existing roles).
     *
     * @param Request $request The HTTP request instance
     * @param User $user The user model instance
     * @return JsonResponse Updated user roles collection
     *
     * @throws \Exception If role sync fails
     */
    public function sync(Request $request, User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $request->validate([
                'roles' => ['required', 'array'],
                'roles.*' => ['exists:roles,id'],
            ]);

            $roleIds = $request->input('roles');
            $roles = Role::whereIn('id', $roleIds)->get();

            // Sync roles (replaces all existing roles)
            $user->syncRoles($roles);

            $user->load('roles.permissions');

            DB::commit();

            return response()->json([
                'message' => 'Roles synced successfully.',
                'data' => RoleResource::collection($user->roles),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while syncing roles.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
