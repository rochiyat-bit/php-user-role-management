<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * AuditLog Model
 *
 * Tracks changes to models in the system for audit purposes.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $event
 * @property string $auditable_type
 * @property int $auditable_id
 * @property array|null $old_values
 * @property array|null $new_values
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property \Illuminate\Support\Carbon|null $created_at
 *
 * @property-read \App\Models\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Model $auditable
 */
class AuditLog extends Model
{
    use HasFactory;

    /**
     * Indicates if the model should use timestamps.
     *
     * Only created_at is used, updated_at is disabled.
     *
     * @var bool
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
        'user_id' => 'integer',
        'auditable_id' => 'integer',
    ];

    /**
     * Get the user that performed this audit action.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the auditable entity (polymorphic relationship).
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Log a new audit entry.
     *
     * @param string $event
     * @param \Illuminate\Database\Eloquent\Model $auditable
     * @param array|null $oldValues
     * @param array|null $newValues
     * @param int|null $userId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return static
     */
    public static function log(
        string $event,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): static {
        return static::create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'auditable_type' => get_class($auditable),
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress ?? request()->ip(),
            'user_agent' => $userAgent ?? request()->userAgent(),
        ]);
    }

    /**
     * Get the changes between old and new values.
     *
     * @return array
     */
    public function getChanges(): array
    {
        $changes = [];
        $oldValues = $this->old_values ?? [];
        $newValues = $this->new_values ?? [];

        $allKeys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));

        foreach ($allKeys as $key) {
            $old = $oldValues[$key] ?? null;
            $new = $newValues[$key] ?? null;

            if ($old !== $new) {
                $changes[$key] = [
                    'old' => $old,
                    'new' => $new,
                ];
            }
        }

        return $changes;
    }

    /**
     * Check if a specific attribute was changed.
     *
     * @param string $attribute
     * @return bool
     */
    public function hasChanged(string $attribute): bool
    {
        $oldValues = $this->old_values ?? [];
        $newValues = $this->new_values ?? [];

        $oldValue = $oldValues[$attribute] ?? null;
        $newValue = $newValues[$attribute] ?? null;

        return $oldValue !== $newValue;
    }

    /**
     * Get the old value of a specific attribute.
     *
     * @param string $attribute
     * @return mixed
     */
    public function getOldValue(string $attribute): mixed
    {
        return ($this->old_values ?? [])[$attribute] ?? null;
    }

    /**
     * Get the new value of a specific attribute.
     *
     * @param string $attribute
     * @return mixed
     */
    public function getNewValue(string $attribute): mixed
    {
        return ($this->new_values ?? [])[$attribute] ?? null;
    }
}
