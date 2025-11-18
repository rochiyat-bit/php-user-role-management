<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Check Role Middleware
 *
 * Verifies that the authenticated user has the required role(s).
 * Supports both OR logic (any of the roles) and AND logic (all roles).
 *
 * Usage:
 * - OR logic: ->middleware('role:admin|manager')
 * - AND logic: ->middleware('role:admin,manager,and')
 *
 * @package App\Http\Middleware
 */
class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     * @param string $roles Pipe-separated (OR) or comma-separated (AND) role names
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string $roles): Response
    {
        // Check if user is authenticated
        if (!$request->user()) {
            return $this->unauthorizedResponse('Authentication required.');
        }

        $user = $request->user();

        // Parse roles and determine logic type
        $parsedRoles = $this->parseRoles($roles);
        $requireAll = $parsedRoles['require_all'];
        $rolesList = $parsedRoles['roles'];

        // Check if user has required role(s)
        $hasAccess = $requireAll
            ? $user->hasAllRoles($rolesList)
            : $user->hasAnyRole($rolesList);

        if (!$hasAccess) {
            $message = $requireAll
                ? sprintf(
                    'You must have all of the following roles: %s',
                    implode(', ', $rolesList)
                )
                : sprintf(
                    'You must have at least one of the following roles: %s',
                    implode(', ', $rolesList)
                );

            return $this->unauthorizedResponse($message);
        }

        return $next($request);
    }

    /**
     * Parse the roles string into an array and determine logic type.
     *
     * Supports:
     * - Pipe-separated for OR logic: "admin|manager"
     * - Comma-separated with 'and' suffix for AND logic: "admin,manager,and"
     *
     * @param string $roles
     * @return array{roles: array<string>, require_all: bool}
     */
    protected function parseRoles(string $roles): array
    {
        // Check for OR logic (pipe-separated)
        if (str_contains($roles, '|')) {
            return [
                'roles' => array_map('trim', explode('|', $roles)),
                'require_all' => false,
            ];
        }

        // Check for AND logic (comma-separated with 'and' suffix)
        $parts = array_map('trim', explode(',', $roles));

        // Check if last part is 'and'
        $requireAll = false;
        if (count($parts) > 1 && strtolower(end($parts)) === 'and') {
            $requireAll = true;
            array_pop($parts); // Remove 'and' from the roles list
        }

        return [
            'roles' => $parts,
            'require_all' => $requireAll,
        ];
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
