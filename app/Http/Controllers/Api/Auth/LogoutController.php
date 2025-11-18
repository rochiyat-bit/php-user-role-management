<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Logout Controller
 *
 * Handles user logout operations.
 * Revokes authentication tokens and logs user activity.
 *
 * @package App\Http\Controllers\Api\Auth
 */
class LogoutController extends Controller
{
    /**
     * Handle user logout request.
     *
     * Revokes the current access token, logs the logout activity,
     * and returns a success message.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Success message
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            // Log logout activity
            UserActivity::create([
                'user_id' => $user->id,
                'activity_type' => 'logout',
                'description' => 'User logged out',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => [
                    'token_name' => $request->user()->currentAccessToken()?->name,
                ],
            ]);

            // Revoke current access token
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'message' => 'Logout successful.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred during logout.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
