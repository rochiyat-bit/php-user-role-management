<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Register Controller
 *
 * Handles user registration operations.
 * Creates new users with default role and sends welcome notifications.
 *
 * @package App\Http\Controllers\Api\Auth
 */
class RegisterController extends Controller
{
    /**
     * Handle user registration request.
     *
     * Creates a new user account with pending status, assigns default User role,
     * sends welcome email notification (queued), and returns authentication token.
     *
     * @param RegisterRequest $request Validated registration request
     * @return JsonResponse User data with authentication token
     *
     * @throws \Exception If registration fails
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            // Create new user with pending status
            $user = User::create([
                'username' => $request->input('username'),
                'email' => $request->input('email'),
                'password' => $request->input('password'),
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'phone' => $request->input('phone'),
                'status' => 'pending',
            ]);

            // Assign default 'User' role
            $defaultRole = Role::where('name', 'user')->first();

            if ($defaultRole) {
                $user->assignRole($defaultRole);
            }

            // Send welcome email (queued)
            if (class_exists(WelcomeNotification::class)) {
                $user->notify(new WelcomeNotification());
            }

            // Create Sanctum token
            $tokenName = $request->input('device_name', 'web-browser');
            $token = $user->createToken($tokenName)->plainTextToken;

            // Load relationships
            $user->load(['roles', 'permissions']);

            DB::commit();

            return response()->json([
                'message' => 'Registration successful. Please verify your email address.',
                'data' => [
                    'user' => new UserResource($user),
                    'token' => $token,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'An error occurred during registration.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
