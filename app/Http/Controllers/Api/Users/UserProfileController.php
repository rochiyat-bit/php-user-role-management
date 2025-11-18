<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * User Profile Controller
 *
 * Handles authenticated user's profile operations including viewing,
 * updating profile, changing password, and uploading avatar.
 *
 * @package App\Http\Controllers\Api\Users
 */
class UserProfileController extends Controller
{
    /**
     * Get the authenticated user's profile.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse User profile resource
     */
    public function show(Request $request): JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();
            $user->load(['roles.permissions', 'permissions']);

            return response()->json([
                'message' => 'Profile retrieved successfully.',
                'data' => new UserResource($user),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving profile.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Update the authenticated user's profile.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Updated user profile resource
     *
     * @throws \Exception If profile update fails
     */
    public function update(Request $request): JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $validated = $request->validate([
                'username' => ['sometimes', 'string', 'max:255', 'unique:users,username,' . $user->id],
                'email' => ['sometimes', 'email', 'max:255', 'unique:users,email,' . $user->id],
                'first_name' => ['nullable', 'string', 'max:255'],
                'last_name' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
            ]);

            $user->update($validated);
            $user->load(['roles', 'permissions']);

            return response()->json([
                'message' => 'Profile updated successfully.',
                'data' => new UserResource($user),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while updating profile.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Update the authenticated user's password.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Success message
     *
     * @throws \Exception If password update fails
     */
    public function updatePassword(Request $request): JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $validated = $request->validate([
                'current_password' => ['required', 'string'],
                'password' => ['required', 'confirmed', PasswordRule::defaults()],
            ]);

            // Verify current password
            if (!Hash::check($validated['current_password'], $user->password)) {
                return response()->json([
                    'message' => 'Current password is incorrect.',
                    'errors' => [
                        'current_password' => ['The current password is incorrect.']
                    ],
                ], 422);
            }

            // Update password
            $user->update([
                'password' => Hash::make($validated['password'])
            ]);

            // Revoke all tokens except current
            $currentTokenId = $user->currentAccessToken()->id;
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();

            return response()->json([
                'message' => 'Password updated successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while updating password.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Upload and update user avatar image.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Success message with avatar URL
     *
     * @throws \Exception If avatar upload fails
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $validated = $request->validate([
                'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'], // 2MB max
            ]);

            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            // Store new avatar
            $avatarPath = $request->file('avatar')->store('avatars', 'public');

            // Update user avatar path
            $user->update([
                'avatar' => $avatarPath
            ]);

            return response()->json([
                'message' => 'Avatar uploaded successfully.',
                'data' => [
                    'avatar_url' => Storage::disk('public')->url($avatarPath),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while uploading avatar.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
