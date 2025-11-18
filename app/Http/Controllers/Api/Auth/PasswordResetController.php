<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Password Reset Controller
 *
 * Handles password reset operations including sending reset links
 * and processing password resets with tokens.
 *
 * @package App\Http\Controllers\Api\Auth
 */
class PasswordResetController extends Controller
{
    /**
     * Send password reset link to user's email.
     *
     * Validates the email and sends a password reset link if the user exists.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Success or error message
     *
     * @throws ValidationException If email validation fails
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => ['required', 'email', 'exists:users,email'],
            ]);

            // Send password reset link
            $status = Password::sendResetLink(
                $request->only('email')
            );

            if ($status === Password::RESET_LINK_SENT) {
                return response()->json([
                    'message' => 'Password reset link sent to your email address.',
                ], 200);
            }

            throw ValidationException::withMessages([
                'email' => [trans($status)],
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while sending reset link.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Reset user password with token.
     *
     * Validates the reset token and updates the user's password.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Success or error message
     *
     * @throws ValidationException If validation or token verification fails
     */
    public function resetPassword(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'token' => ['required', 'string'],
                'email' => ['required', 'email', 'exists:users,email'],
                'password' => ['required', 'confirmed', PasswordRule::defaults()],
            ]);

            // Reset password
            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (User $user, string $password) {
                    $user->forceFill([
                        'password' => Hash::make($password)
                    ])->save();

                    // Revoke all existing tokens
                    $user->tokens()->delete();
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'message' => 'Password has been reset successfully.',
                ], 200);
            }

            throw ValidationException::withMessages([
                'email' => [trans($status)],
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while resetting password.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
