<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Roles;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Role User Controller
 *
 * Handles retrieval of users assigned to a specific role.
 *
 * @package App\Http\Controllers\Api\Roles
 */
class RoleUserController extends Controller
{
    /**
     * Get all users assigned to a specific role.
     *
     * Supports pagination and search functionality.
     *
     * @param Role $role The role model instance
     * @param Request $request The HTTP request instance
     * @return JsonResponse Paginated users collection
     */
    public function index(Role $role, Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $search = $request->input('search');

            $query = $role->users()->with(['roles', 'permissions']);

            // Apply search
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('username', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('first_name', 'LIKE', "%{$search}%")
                        ->orWhere('last_name', 'LIKE', "%{$search}%");
                });
            }

            $users = $query->paginate($perPage);

            return response()->json([
                'message' => 'Role users retrieved successfully.',
                'data' => UserResource::collection($users),
                'meta' => [
                    'role' => $role->name,
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving role users.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
