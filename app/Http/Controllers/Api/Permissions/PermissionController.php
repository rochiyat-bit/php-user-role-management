<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Permissions;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Permission Controller
 *
 * Handles CRUD operations for permissions including listing, creation,
 * updating, deletion, and grouping by category.
 *
 * @package App\Http\Controllers\Api\Permissions
 */
class PermissionController extends Controller
{
    /**
     * Display a paginated list of permissions.
     *
     * Supports pagination, search, and filtering by group.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Paginated permission collection
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $search = $request->input('search');
            $groupName = $request->input('group_name');

            $query = Permission::query();

            // Apply search
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            // Filter by group name
            if ($groupName) {
                $query->where('group_name', $groupName);
            }

            // Sort by group and name
            $query->orderBy('group_name', 'asc')->orderBy('name', 'asc');

            $permissions = $query->paginate($perPage);

            return response()->json([
                'message' => 'Permissions retrieved successfully.',
                'data' => PermissionResource::collection($permissions),
                'meta' => [
                    'current_page' => $permissions->currentPage(),
                    'last_page' => $permissions->lastPage(),
                    'per_page' => $permissions->perPage(),
                    'total' => $permissions->total(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Store a newly created permission.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Created permission resource
     *
     * @throws \Exception If permission creation fails
     */
    public function store(Request $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
                'slug' => ['nullable', 'string', 'max:255', 'unique:permissions,slug'],
                'description' => ['nullable', 'string', 'max:500'],
                'group_name' => ['nullable', 'string', 'max:255'],
                'guard_name' => ['sometimes', 'string', 'max:255'],
            ]);

            $permission = Permission::create($validated);

            DB::commit();

            return response()->json([
                'message' => 'Permission created successfully.',
                'data' => new PermissionResource($permission),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while creating permission.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Display the specified permission.
     *
     * @param Permission $permission The permission model instance
     * @return JsonResponse Permission resource
     */
    public function show(Permission $permission): JsonResponse
    {
        try {
            // Load relationships
            $permission->load(['roles', 'users']);

            return response()->json([
                'message' => 'Permission retrieved successfully.',
                'data' => new PermissionResource($permission),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving permission.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Update the specified permission.
     *
     * @param Request $request The HTTP request instance
     * @param Permission $permission The permission model instance
     * @return JsonResponse Updated permission resource
     *
     * @throws \Exception If permission update fails
     */
    public function update(Request $request, Permission $permission): JsonResponse
    {
        DB::beginTransaction();

        try {
            $validated = $request->validate([
                'name' => ['sometimes', 'string', 'max:255', 'unique:permissions,name,' . $permission->id],
                'slug' => ['nullable', 'string', 'max:255', 'unique:permissions,slug,' . $permission->id],
                'description' => ['nullable', 'string', 'max:500'],
                'group_name' => ['nullable', 'string', 'max:255'],
            ]);

            $permission->update($validated);

            DB::commit();

            return response()->json([
                'message' => 'Permission updated successfully.',
                'data' => new PermissionResource($permission),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while updating permission.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Delete the specified permission.
     *
     * @param Permission $permission The permission model instance
     * @return JsonResponse Success message
     *
     * @throws \Exception If permission deletion fails
     */
    public function destroy(Permission $permission): JsonResponse
    {
        try {
            // Check if permission is assigned to any roles
            if ($permission->roles()->count() > 0) {
                return response()->json([
                    'message' => 'Cannot delete permission that is assigned to roles.',
                    'roles_count' => $permission->roles()->count(),
                ], 409);
            }

            // Check if permission is assigned to any users
            if ($permission->users()->count() > 0) {
                return response()->json([
                    'message' => 'Cannot delete permission that is assigned to users.',
                    'users_count' => $permission->users()->count(),
                ], 409);
            }

            $permission->delete();

            return response()->json([
                'message' => 'Permission deleted successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while deleting permission.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Get permissions grouped by group_name.
     *
     * Returns all permissions organized by their group name for easier
     * categorization and display.
     *
     * @return JsonResponse Grouped permissions collection
     */
    public function grouped(): JsonResponse
    {
        try {
            $permissions = Permission::orderBy('group_name', 'asc')
                ->orderBy('name', 'asc')
                ->get()
                ->groupBy('group_name');

            $grouped = $permissions->map(function ($group, $groupName) {
                return [
                    'group_name' => $groupName ?: 'Uncategorized',
                    'permissions' => PermissionResource::collection($group),
                ];
            })->values();

            return response()->json([
                'message' => 'Grouped permissions retrieved successfully.',
                'data' => $grouped,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving grouped permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
