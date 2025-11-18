<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Auditable Trait
 *
 * Automatically logs model changes to the audit_logs table.
 *
 * This trait hooks into Eloquent model events (created, updated, deleted, restored)
 * and creates audit log entries capturing old and new values, user information,
 * IP address, and user agent.
 *
 * Usage:
 * ```php
 * use App\Traits\Auditable;
 *
 * class YourModel extends Model
 * {
 *     use Auditable;
 *
 *     // Optionally customize auditable events
 *     protected array $auditableEvents = ['created', 'updated', 'deleted'];
 *
 *     // Optionally exclude specific attributes from audit logs
 *     protected array $auditExcludedAttributes = ['password', 'remember_token'];
 * }
 * ```
 *
 * @package App\Traits
 */
trait Auditable
{
    /**
     * Boot the Auditable trait for the model.
     *
     * This method hooks into Eloquent model events to automatically
     * log changes to the audit_logs table.
     *
     * @return void
     */
    public static function bootAuditable(): void
    {
        // Hook into the created event
        static::created(function (Model $model): void {
            if ($model->shouldAuditEvent('created')) {
                $model->auditEvent('created', [], $model->getAuditableAttributes());
            }
        });

        // Hook into the updated event
        static::updated(function (Model $model): void {
            if ($model->shouldAuditEvent('updated')) {
                $model->auditEvent(
                    'updated',
                    $model->getOriginalAuditableAttributes(),
                    $model->getAuditableAttributes()
                );
            }
        });

        // Hook into the deleted event
        static::deleted(function (Model $model): void {
            if ($model->shouldAuditEvent('deleted')) {
                $model->auditEvent(
                    'deleted',
                    $model->getOriginalAuditableAttributes(),
                    []
                );
            }
        });

        // Hook into the restored event (for soft deletes)
        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                if ($model->shouldAuditEvent('restored')) {
                    $model->auditEvent(
                        'restored',
                        [],
                        $model->getAuditableAttributes()
                    );
                }
            });
        }
    }

    /**
     * Get the events that should be audited.
     *
     * Can be overridden in the model to customize which events are audited.
     *
     * @return array<string>
     */
    public function getAuditableEvents(): array
    {
        return $this->auditableEvents ?? ['created', 'updated', 'deleted', 'restored'];
    }

    /**
     * Check if a specific event should be audited.
     *
     * @param string $event The event name to check
     * @return bool
     */
    protected function shouldAuditEvent(string $event): bool
    {
        return in_array($event, $this->getAuditableEvents(), true);
    }

    /**
     * Get the attributes that should be excluded from audit logs.
     *
     * Can be overridden in the model to exclude sensitive attributes.
     *
     * @return array<string>
     */
    public function getAuditExcludedAttributes(): array
    {
        return $this->auditExcludedAttributes ?? [
            'password',
            'remember_token',
            'email_verified_at',
            'created_at',
            'updated_at',
            'deleted_at',
        ];
    }

    /**
     * Get the current attributes that should be audited.
     *
     * Filters out excluded attributes and transforms the data.
     *
     * @return array<string, mixed>
     */
    protected function getAuditableAttributes(): array
    {
        $attributes = $this->getAttributes();
        $excluded = $this->getAuditExcludedAttributes();

        $filtered = array_diff_key($attributes, array_flip($excluded));

        return $this->transformAuditData($filtered);
    }

    /**
     * Get the original (pre-change) attributes that should be audited.
     *
     * Only includes attributes that have actually changed.
     *
     * @return array<string, mixed>
     */
    protected function getOriginalAuditableAttributes(): array
    {
        $original = $this->getOriginal();
        $excluded = $this->getAuditExcludedAttributes();
        $changes = $this->getDirty();

        // Only include original values for attributes that changed
        $changedOriginals = array_intersect_key($original, $changes);
        $filtered = array_diff_key($changedOriginals, array_flip($excluded));

        return $this->transformAuditData($filtered);
    }

    /**
     * Transform audit data before storing.
     *
     * This method can be overridden in models to customize how data is stored
     * in audit logs. For example, to format dates, serialize objects, etc.
     *
     * @param array<string, mixed> $data The data to transform
     * @return array<string, mixed>
     */
    public function transformAuditData(array $data): array
    {
        $transformed = [];

        foreach ($data as $key => $value) {
            // Convert dates to ISO 8601 strings for better readability
            if ($value instanceof \DateTimeInterface) {
                $transformed[$key] = $value->toIso8601String();
            }
            // Convert boolean values to strings for clarity
            elseif (is_bool($value)) {
                $transformed[$key] = $value ? 'true' : 'false';
            }
            // Convert null to string for consistency
            elseif ($value === null) {
                $transformed[$key] = null;
            }
            // Keep other values as-is
            else {
                $transformed[$key] = $value;
            }
        }

        return $transformed;
    }

    /**
     * Create an audit log entry.
     *
     * @param string $event The event type (created, updated, deleted, restored)
     * @param array<string, mixed> $oldValues The old attribute values
     * @param array<string, mixed> $newValues The new attribute values
     * @return \App\Models\AuditLog
     */
    protected function auditEvent(string $event, array $oldValues, array $newValues): AuditLog
    {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => get_class($this),
            'auditable_id' => $this->getKey(),
            'old_values' => empty($oldValues) ? null : $oldValues,
            'new_values' => empty($newValues) ? null : $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Get all audit logs for this model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * Get recent audit logs for this model.
     *
     * @param int $limit Number of logs to retrieve
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function recentAuditLogs(int $limit = 10)
    {
        return $this->auditLogs()
            ->with('user')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Get audit logs for a specific event type.
     *
     * @param string $event The event type to filter by
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function auditLogsByEvent(string $event)
    {
        return $this->auditLogs()
            ->where('event', $event)
            ->with('user')
            ->latest()
            ->get();
    }
}
