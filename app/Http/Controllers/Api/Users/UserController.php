<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * User Controller
 *
 * Handles CRUD operations for users including listing, creation,
 * updating, soft deletion, restoration, and permanent deletion.
 *
 * @package App\Http\Controllers\Api\Users
 */
class UserController extends Controller
{
    /**
     * Display a paginated list of users.
     *
     * Supports pagination, search, and filtering by status, role, and date range.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Paginated user collection
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $search = $request->input('search');
            $status = $request->input('status');
            $role = $request->input('role');
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
            $includeTrashed = $request->boolean('include_trashed');

            $query = User::query()->with(['roles', 'permissions']);

            // Include soft deleted users if requested
            if ($includeTrashed) {
                $query->withTrashed();
            }

            // Apply search
            if ($search) {
                $query->search($search);
            }

            // Filter by status
            if ($status) {
                $query->where('status', $status);
            }

            // Filter by role
            if ($role) {
                $query->byRole($role);
            }

            // Filter by date range
            if ($fromDate) {
                $query->whereDate('created_at', '>=', $fromDate);
            }

            if ($toDate) {
                $query->whereDate('created_at', '<=', $toDate);
            }

            // Sort by latest first
            $query->latest();

            $users = $query->paginate($perPage);

            return response()->json([
                'message' => 'Users retrieved successfully.',
                'data' => UserResource::collection($users),
                'meta' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving users.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Store a newly created user.
     *
     * @param StoreUserRequest $request Validated user creation request
     * @return JsonResponse Created user resource
     *
     * @throws \Exception If user creation fails
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $user = User::create($request->validated());

            // Assign roles if provided
            if ($request->has('roles')) {
                $roleIds = $request->input('roles');
                $roles = Role::whereIn('id', $roleIds)->get();
                $user->syncRoles($roles);
            }

            // Assign permissions if provided
            if ($request->has('permissions')) {
                $user->syncPermissions($request->input('permissions'));
            }

            $user->load(['roles', 'permissions']);

            DB::commit();

            return response()->json([
                'message' => 'User created successfully.',
                'data' => new UserResource($user),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while creating user.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Display the specified user.
     *
     * @param User $user The user model instance
     * @return JsonResponse User resource with relationships
     */
    public function show(User $user): JsonResponse
    {
        try {
            $user->load(['roles.permissions', 'permissions', 'activities' => function ($query) {
                $query->latest()->limit(10);
            }]);

            return response()->json([
                'message' => 'User retrieved successfully.',
                'data' => new UserResource($user),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving user.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Update the specified user.
     *
     * @param UpdateUserRequest $request Validated user update request
     * @param User $user The user model instance
     * @return JsonResponse Updated user resource
     *
     * @throws \Exception If user update fails
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $user->update($request->validated());

            // Update roles if provided
            if ($request->has('roles')) {
                $roleIds = $request->input('roles');
                $roles = Role::whereIn('id', $roleIds)->get();
                $user->syncRoles($roles);
            }

            // Update permissions if provided
            if ($request->has('permissions')) {
                $user->syncPermissions($request->input('permissions'));
            }

            $user->load(['roles', 'permissions']);

            DB::commit();

            return response()->json([
                'message' => 'User updated successfully.',
                'data' => new UserResource($user),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while updating user.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Soft delete the specified user.
     *
     * @param User $user The user model instance
     * @return JsonResponse Success message
     *
     * @throws \Exception If user deletion fails
     */
    public function destroy(User $user): JsonResponse
    {
        try {
            $user->delete();

            return response()->json([
                'message' => 'User deleted successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while deleting user.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Restore a soft deleted user.
     *
     * @param int $id The user ID
     * @return JsonResponse Restored user resource
     *
     * @throws \Exception If user restoration fails
     */
    public function restore(int $id): JsonResponse
    {
        try {
            $user = User::withTrashed()->findOrFail($id);

            if (!$user->trashed()) {
                return response()->json([
                    'message' => 'User is not deleted.',
                ], 400);
            }

            $user->restore();
            $user->load(['roles', 'permissions']);

            return response()->json([
                'message' => 'User restored successfully.',
                'data' => new UserResource($user),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while restoring user.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Permanently delete the specified user.
     *
     * @param int $id The user ID
     * @return JsonResponse Success message
     *
     * @throws \Exception If permanent deletion fails
     */
    public function forceDestroy(int $id): JsonResponse
    {
        try {
            $user = User::withTrashed()->findOrFail($id);

            $user->forceDelete();

            return response()->json([
                'message' => 'User permanently deleted.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while permanently deleting user.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
