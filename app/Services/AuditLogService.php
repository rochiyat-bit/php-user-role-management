<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Audit Log Service
 *
 * Handles all audit log-related business logic including creating logs,
 * querying logs with filters, and exporting audit data.
 *
 * @package App\Services
 */
class AuditLogService
{
    /**
     * Create a new audit log entry.
     *
     * Captures information about a model change including the event type,
     * old and new values, user who performed the action, IP address, and user agent.
     *
     * @param string $event The event type (created, updated, deleted, restored, etc.)
     * @param \Illuminate\Database\Eloquent\Model $auditable The model being audited
     * @param array<string, mixed> $oldValues The old attribute values before change
     * @param array<string, mixed> $newValues The new attribute values after change
     * @return \App\Models\AuditLog
     *
     * @throws \Exception If log creation fails
     */
    public function log(
        string $event,
        Model $auditable,
        array $oldValues = [],
        array $newValues = []
    ): AuditLog {
        try {
            return AuditLog::create([
                'user_id' => Auth::id(),
                'event' => $event,
                'auditable_type' => get_class($auditable),
                'auditable_id' => $auditable->getKey(),
                'old_values' => !empty($oldValues) ? $this->sanitizeValues($oldValues) : null,
                'new_values' => !empty($newValues) ? $this->sanitizeValues($newValues) : null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Log the error but don't throw to prevent breaking the main operation
            Log::error('Failed to create audit log', [
                'event' => $event,
                'auditable_type' => get_class($auditable),
                'auditable_id' => $auditable->getKey(),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Get audit logs for a specific model.
     *
     * Retrieves all audit log entries for a given model instance.
     *
     * @param \Illuminate\Database\Eloquent\Model $model The model to get logs for
     * @param array<string, mixed> $filters Optional filters (event, user_id, date_from, date_to, limit)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getLogsForModel(Model $model, array $filters = []): Collection
    {
        $query = AuditLog::where('auditable_type', get_class($model))
            ->where('auditable_id', $model->getKey())
            ->with('user');

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * Get audit logs created by a specific user.
     *
     * Retrieves all audit log entries created by a given user.
     *
     * @param \App\Models\User $user The user to get logs for
     * @param array<string, mixed> $filters Optional filters (event, auditable_type, date_from, date_to, limit)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getLogsForUser(User $user, array $filters = []): Collection
    {
        $query = AuditLog::where('user_id', $user->id)
            ->with(['user', 'auditable']);

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * Get recent audit logs.
     *
     * Retrieves the most recent audit log entries across all models.
     *
     * @param int $limit Number of logs to retrieve (default: 50)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getRecentLogs(int $limit = 50): Collection
    {
        return AuditLog::with(['user', 'auditable'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Export audit logs with filters.
     *
     * Retrieves audit logs matching the provided filters for export purposes.
     * Returns a collection that can be further processed for CSV, Excel, or JSON export.
     *
     * @param array<string, mixed> $filters Filters (event, auditable_type, user_id, date_from, date_to, ip_address)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function export(array $filters = []): Collection
    {
        $query = AuditLog::with(['user', 'auditable']);

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * Get audit logs for a specific event type.
     *
     * @param string $event The event type to filter by
     * @param int $limit Optional limit (default: 100)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getLogsByEvent(string $event, int $limit = 100): Collection
    {
        return AuditLog::where('event', $event)
            ->with(['user', 'auditable'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Get audit logs for a specific model type.
     *
     * @param string $auditableType The fully qualified class name of the model
     * @param array<string, mixed> $filters Optional filters
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getLogsByModelType(string $auditableType, array $filters = []): Collection
    {
        $query = AuditLog::where('auditable_type', $auditableType)
            ->with(['user', 'auditable']);

        return $this->applyFilters($query, $filters)->get();
    }

    /**
     * Get audit log statistics.
     *
     * Returns aggregated statistics about audit logs.
     *
     * @param array<string, mixed> $filters Optional filters (date_from, date_to)
     * @return array<string, mixed>
     */
    public function getStatistics(array $filters = []): array
    {
        $query = AuditLog::query();

        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        $total = $query->count();
        $byEvent = $query->clone()->select('event', DB::raw('count(*) as count'))
            ->groupBy('event')
            ->pluck('count', 'event')
            ->toArray();

        $byModelType = $query->clone()->select('auditable_type', DB::raw('count(*) as count'))
            ->groupBy('auditable_type')
            ->pluck('count', 'auditable_type')
            ->toArray();

        $byUser = $query->clone()->select('user_id', DB::raw('count(*) as count'))
            ->groupBy('user_id')
            ->with('user')
            ->get()
            ->pluck('count', 'user.username')
            ->toArray();

        return [
            'total' => $total,
            'by_event' => $byEvent,
            'by_model_type' => $byModelType,
            'by_user' => $byUser,
        ];
    }

    /**
     * Delete old audit logs.
     *
     * Removes audit logs older than the specified number of days.
     * Useful for maintaining database size and complying with data retention policies.
     *
     * @param int $days Number of days to keep (logs older than this will be deleted)
     * @return int Number of logs deleted
     *
     * @throws \Exception If deletion fails
     */
    public function deleteOldLogs(int $days = 365): int
    {
        try {
            $cutoffDate = now()->subDays($days);

            return AuditLog::where('created_at', '<', $cutoffDate)->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete old audit logs', [
                'days' => $days,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Get changes between two audit log entries.
     *
     * Useful for tracking the evolution of a model over time.
     *
     * @param \App\Models\AuditLog $fromLog The earlier audit log
     * @param \App\Models\AuditLog $toLog The later audit log
     * @return array<string, mixed>
     */
    public function getChangesBetweenLogs(AuditLog $fromLog, AuditLog $toLog): array
    {
        if ($fromLog->auditable_type !== $toLog->auditable_type ||
            $fromLog->auditable_id !== $toLog->auditable_id) {
            throw new \InvalidArgumentException(
                'Both audit logs must be for the same model instance.'
            );
        }

        $fromValues = $fromLog->new_values ?? [];
        $toValues = $toLog->new_values ?? [];

        $changes = [];
        $allKeys = array_unique(array_merge(array_keys($fromValues), array_keys($toValues)));

        foreach ($allKeys as $key) {
            $fromValue = $fromValues[$key] ?? null;
            $toValue = $toValues[$key] ?? null;

            if ($fromValue !== $toValue) {
                $changes[$key] = [
                    'from' => $fromValue,
                    'to' => $toValue,
                ];
            }
        }

        return $changes;
    }

    /**
     * Get audit trail for a model.
     *
     * Returns a chronological history of all changes to a model.
     *
     * @param \Illuminate\Database\Eloquent\Model $model The model to get audit trail for
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAuditTrail(Model $model): Collection
    {
        return AuditLog::where('auditable_type', get_class($model))
            ->where('auditable_id', $model->getKey())
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Apply filters to an audit log query.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query The query builder instance
     * @param array<string, mixed> $filters The filters to apply
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected function applyFilters($query, array $filters)
    {
        // Filter by event type
        if (!empty($filters['event'])) {
            $query->where('event', $filters['event']);
        }

        // Filter by auditable type
        if (!empty($filters['auditable_type'])) {
            $query->where('auditable_type', $filters['auditable_type']);
        }

        // Filter by user ID
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        // Filter by IP address
        if (!empty($filters['ip_address'])) {
            $query->where('ip_address', $filters['ip_address']);
        }

        // Filter by date range
        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        // Search in old and new values
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('old_values', 'LIKE', "%{$search}%")
                    ->orWhere('new_values', 'LIKE', "%{$search}%");
            });
        }

        // Order by created_at descending (most recent first)
        $query->latest();

        // Apply limit if provided
        if (!empty($filters['limit'])) {
            $query->limit((int) $filters['limit']);
        }

        return $query;
    }

    /**
     * Sanitize values before storing in audit logs.
     *
     * Removes sensitive information and formats values appropriately.
     *
     * @param array<string, mixed> $values The values to sanitize
     * @return array<string, mixed>
     */
    protected function sanitizeValues(array $values): array
    {
        $sensitiveKeys = [
            'password',
            'password_confirmation',
            'remember_token',
            'api_token',
            'secret',
            'private_key',
            'access_token',
            'refresh_token',
        ];

        $sanitized = [];

        foreach ($values as $key => $value) {
            // Remove sensitive keys
            if (in_array($key, $sensitiveKeys, true)) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            // Convert dates to ISO 8601 strings
            if ($value instanceof \DateTimeInterface) {
                $sanitized[$key] = $value->toIso8601String();
                continue;
            }

            // Convert boolean to string for clarity
            if (is_bool($value)) {
                $sanitized[$key] = $value ? 'true' : 'false';
                continue;
            }

            // Keep other values as-is
            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
