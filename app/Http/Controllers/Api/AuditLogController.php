<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Audit Log Controller
 *
 * Handles retrieval and filtering of audit logs for tracking
 * system changes and user actions.
 *
 * @package App\Http\Controllers\Api
 */
class AuditLogController extends Controller
{
    /**
     * Display a paginated list of audit logs.
     *
     * Supports pagination and filtering by user, auditable type, event,
     * and date range.
     *
     * @param Request $request The HTTP request instance
     * @return JsonResponse Paginated audit log collection
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $userId = $request->input('user_id');
            $auditableType = $request->input('auditable_type');
            $event = $request->input('event');
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');

            $query = AuditLog::query()->with(['user', 'auditable']);

            // Filter by user
            if ($userId) {
                $query->where('user_id', $userId);
            }

            // Filter by auditable type
            if ($auditableType) {
                $query->where('auditable_type', $auditableType);
            }

            // Filter by event
            if ($event) {
                $query->where('event', $event);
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

            $auditLogs = $query->paginate($perPage);

            return response()->json([
                'message' => 'Audit logs retrieved successfully.',
                'data' => AuditLogResource::collection($auditLogs),
                'meta' => [
                    'current_page' => $auditLogs->currentPage(),
                    'last_page' => $auditLogs->lastPage(),
                    'per_page' => $auditLogs->perPage(),
                    'total' => $auditLogs->total(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving audit logs.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }

    /**
     * Display the specified audit log.
     *
     * @param AuditLog $auditLog The audit log model instance
     * @return JsonResponse Audit log resource
     */
    public function show(AuditLog $auditLog): JsonResponse
    {
        try {
            $auditLog->load(['user', 'auditable']);

            return response()->json([
                'message' => 'Audit log retrieved successfully.',
                'data' => new AuditLogResource($auditLog),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while retrieving audit log.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error',
            ], 500);
        }
    }
}
