<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserActivity Model
 *
 * Tracks user activities and actions in the system.
 *
 * @property int $id
 * @property int $user_id
 * @property string $activity_type
 * @property string|null $description
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array|null $properties
 * @property \Illuminate\Support\Carbon|null $created_at
 *
 * @property-read \App\Models\User $user
 */
class UserActivity extends Model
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
        'activity_type',
        'description',
        'ip_address',
        'user_agent',
        'properties',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'properties' => 'array',
        'created_at' => 'datetime',
        'user_id' => 'integer',
    ];

    /**
     * Get the user that performed this activity.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Log a new user activity.
     *
     * @param int $userId
     * @param string $activityType
     * @param string|null $description
     * @param array $properties
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return static
     */
    public static function log(
        int $userId,
        string $activityType,
        ?string $description = null,
        array $properties = [],
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): static {
        return static::create([
            'user_id' => $userId,
            'activity_type' => $activityType,
            'description' => $description,
            'properties' => $properties,
            'ip_address' => $ipAddress ?? request()->ip(),
            'user_agent' => $userAgent ?? request()->userAgent(),
        ]);
    }
}
