<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Check Permission Middleware
 *
 * Verifies that the authenticated user has the required permission(s).
 * Supports both OR logic (any of the permissions) and AND logic (all permissions).
 *
 * Usage:
 * - OR logic: ->middleware('permission:users.view|users.create')
 * - AND logic: ->middleware('permission:users.view,users.create,and')
 *
 * @package App\Http\Middleware
 */
class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     * @param string $permissions Pipe-separated (OR) or comma-separated (AND) permission names
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        // Check if user is authenticated
        if (!$request->user()) {
            return $this->unauthorizedResponse('Authentication required.');
        }

        $user = $request->user();

        // Parse permissions and determine logic type
        $parsedPermissions = $this->parsePermissions($permissions);
        $requireAll = $parsedPermissions['require_all'];
        $permissionsList = $parsedPermissions['permissions'];

        // Check if user has required permission(s)
        $hasAccess = $requireAll
            ? $this->hasAllPermissions($user, $permissionsList)
            : $this->hasAnyPermission($user, $permissionsList);

        if (!$hasAccess) {
            $message = $requireAll
                ? sprintf(
                    'You must have all of the following permissions: %s',
                    implode(', ', $permissionsList)
                )
                : sprintf(
                    'You must have at least one of the following permissions: %s',
                    implode(', ', $permissionsList)
                );

            return $this->unauthorizedResponse($message);
        }

        return $next($request);
    }

    /**
     * Parse the permissions string into an array and determine logic type.
     *
     * Supports:
     * - Pipe-separated for OR logic: "users.view|users.create"
     * - Comma-separated with 'and' suffix for AND logic: "users.view,users.create,and"
     *
     * @param string $permissions
     * @return array{permissions: array<string>, require_all: bool}
     */
    protected function parsePermissions(string $permissions): array
    {
        // Check for OR logic (pipe-separated)
        if (str_contains($permissions, '|')) {
            return [
                'permissions' => array_map('trim', explode('|', $permissions)),
                'require_all' => false,
            ];
        }

        // Check for AND logic (comma-separated with 'and' suffix)
        $parts = array_map('trim', explode(',', $permissions));

        // Check if last part is 'and'
        $requireAll = false;
        if (count($parts) > 1 && strtolower(end($parts)) === 'and') {
            $requireAll = true;
            array_pop($parts); // Remove 'and' from the permissions list
        }

        return [
            'permissions' => $parts,
            'require_all' => $requireAll,
        ];
    }

    /**
     * Check if user has any of the given permissions.
     *
     * @param \App\Models\User $user
     * @param array<string> $permissions
     * @return bool
     */
    protected function hasAnyPermission($user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($user->hasPermissionTo($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has all of the given permissions.
     *
     * @param \App\Models\User $user
     * @param array<string> $permissions
     * @return bool
     */
    protected function hasAllPermissions($user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$user->hasPermissionTo($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return an unauthorized response.
     *
     * @param string $message
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function unauthorizedResponse(string $message): Response
    {
        return response()->json([
            'message' => $message,
            'error' => 'Forbidden',
            'status' => 403,
        ], 403);
    }
}
