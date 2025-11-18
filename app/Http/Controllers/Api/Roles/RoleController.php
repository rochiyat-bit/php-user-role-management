<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Roles;

use App\Http\Controllers\Controller;
use App\Http\Requests\Roles\StoreRoleRequest;
use App\Http\Requests\Roles\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Role Controller
 *
 * Handles CRUD operations for roles including listing, creation,
 * updating, and deletion with permission management.
 *
 * @package App\Http\Controllers\Api\Roles
 */
class RoleController extends Controller
{
    /**
     * Display a paginated list of roles.
     *
     * Supports pagination, search, and filtering by system roles.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Paginated role collection
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $search = $request->input('search');
            $isSystemRole = $request->input('is_system_role');

            $query = Role::query()->with('permissions');

            // Apply search
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            // Filter by system role
            if ($isSystemRole !== null) {
                if (filter_var($isSystemRole, FILTER_VALIDATE_BOOLEAN)) {
                    $query->systemRoles();
                } else {
                    $query->customRoles();
                }
            }

            // Sort by level and name
            $query->orderBy('level', 'asc')->orderBy('name', 'asc');

            $roles = $query->paginate($perPage);

            return response()->json([
                'message' => 'Roles retrieved successfully.',
                'data' => RoleResource::collection($roles),
                'meta' => [
                    'current_page' => $roles->currentPage(),
                    'last_page' => $roles->lastPage(),
                    'per_page' => $roles->perPage(),
                    'total' => $roles->total(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving roles.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Store a newly created role.
     *
     * @param StoreRoleRequest $request Validated role creation request
     * @return JsonResponse Created role resource
     *
     * @throws \Exception If role creation fails
     */
    public function store(StoreRoleRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $role = Role::create($request->validated());

            // Assign permissions if provided
            if ($request->has('permissions')) {
                $permissionIds = $request->input('permissions');
                $permissions = Permission::whereIn('id', $permissionIds)->get();
                $role->syncPermissions($permissions);
            }

            $role->load('permissions');

            DB::commit();

            return response()->json([
                'message' => 'Role created successfully.',
                'data' => new RoleResource($role),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while creating role.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Display the specified role.
     *
     * @param Role $role The role model instance
     * @return JsonResponse Role resource with relationships
     */
    public function show(Role $role): JsonResponse
    {
        try {
            $role->load(['permissions', 'users']);

            return response()->json([
                'message' => 'Role retrieved successfully.',
                'data' => new RoleResource($role),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving role.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Update the specified role.
     *
     * @param UpdateRoleRequest $request Validated role update request
     * @param Role $role The role model instance
     * @return JsonResponse Updated role resource
     *
     * @throws \Exception If role update fails
     */
    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        DB::beginTransaction();

        try {
            // Prevent updating system roles
            if ($role->is_system_role) {
                return response()->json([
                    'message' => 'System roles cannot be modified.',
                ], 403);
            }

            $role->update($request->validated());

            // Update permissions if provided
            if ($request->has('permissions')) {
                $permissionIds = $request->input('permissions');
                $permissions = Permission::whereIn('id', $permissionIds)->get();
                $role->syncPermissions($permissions);
            }

            $role->load('permissions');

            DB::commit();

            return response()->json([
                'message' => 'Role updated successfully.',
                'data' => new RoleResource($role),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while updating role.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Delete the specified role.
     *
     * @param Role $role The role model instance
     * @return JsonResponse Success message
     *
     * @throws \Exception If role deletion fails
     */
    public function destroy(Role $role): JsonResponse
    {
        try {
            // Prevent deleting system roles
            if ($role->is_system_role) {
                return response()->json([
                    'message' => 'System roles cannot be deleted.',
                ], 403);
            }

            // Check if role is assigned to any users
            if ($role->users()->count() > 0) {
                return response()->json([
                    'message' => 'Cannot delete role that is assigned to users.',
                    'users_count' => $role->users()->count(),
                ], 409);
            }

            $role->delete();

            return response()->json([
                'message' => 'Role deleted successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while deleting role.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
