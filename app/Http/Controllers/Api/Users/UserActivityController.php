<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserActivityResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * User Activity Controller
 *
 * Handles retrieval and filtering of user activity logs.
 *
 * @package App\Http\Controllers\Api\Users
 */
class UserActivityController extends Controller
{
    /**
     * Get user activities with filtering options.
     *
     * Supports pagination and filtering by activity type and date range.
     *
     * @param User $user The user model instance
     * @param Request $request The HTTP request instance
     * @return JsonResponse Paginated user activities collection
     */
    public function index(User $user, Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $activityType = $request->input('activity_type');
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');

            $query = $user->activities()->latest();

            // Filter by activity type
            if ($activityType) {
                $query->where('activity_type', $activityType);
            }

            // Filter by date range
            if ($fromDate) {
                $query->whereDate('created_at', '>=', $fromDate);
            }

            if ($toDate) {
                $query->whereDate('created_at', '<=', $toDate);
            }

            $activities = $query->paginate($perPage);

            return response()->json([
                'message' => 'User activities retrieved successfully.',
                'data' => UserActivityResource::collection($activities),
                'meta' => [
                    'current_page' => $activities->currentPage(),
                    'last_page' => $activities->lastPage(),
                    'per_page' => $activities->perPage(),
                    'total' => $activities->total(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving user activities.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
