<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login Controller
 *
 * Handles user authentication and login operations.
 * Includes rate limiting, token generation, and activity tracking.
 *
 * @package App\Http\Controllers\Api\Auth
 */
class LoginController extends Controller
{
    /**
     * Handle user login request.
     *
     * Validates credentials, updates login metadata, creates Sanctum token,
     * and returns authenticated user with roles and permissions.
     *
     * @param LoginRequest $request Validated login request
     * @return JsonResponse User data with authentication token
     *
     * @throws ValidationException If credentials are invalid
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            // Apply rate limiting (5 attempts per minute)
            $key = 'login:' . $request->ip();

            if (RateLimiter::tooManyAttempts($key, 5)) {
                $seconds = RateLimiter::availableIn($key);

                throw ValidationException::withMessages([
                    'email' => [
                        "Too many login attempts. Please try again in {$seconds} seconds."
                    ]
                ]);
            }

            // Attempt authentication
            $credentials = $request->only('email', 'password');

            if (!Auth::attempt($credentials)) {
                // Increment rate limiter on failed attempt
                RateLimiter::hit($key, 60);

                throw ValidationException::withMessages([
                    'email' => ['The provided credentials are incorrect.']
                ]);
            }

            /** @var User $user */
            $user = Auth::user();

            // Check if user account is active
            if ($user->status !== 'active') {
                Auth::logout();

                return response()->json([
                    'message' => 'Your account is not active. Please contact support.',
                ], 403);
            }

            // Update last login information
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            // Clear rate limiter on successful login
            RateLimiter::clear($key);

            // Create Sanctum token
            $tokenName = $request->input('device_name', 'web-browser');
            $token = $user->createToken($tokenName)->plainTextToken;

            // Load relationships
            $user->load(['roles.permissions', 'permissions']);

            // Get all permissions (from roles and direct permissions)
            $permissions = $user->getAllPermissions()->pluck('name')->unique()->values();
            $roles = $user->roles->pluck('name');

            return response()->json([
                'message' => 'Login successful.',
                'data' => [
                    'user' => new UserResource($user),
                    'token' => $token,
                    'roles' => $roles,
                    'permissions' => $permissions,
                ],
            ], 200);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred during login.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
