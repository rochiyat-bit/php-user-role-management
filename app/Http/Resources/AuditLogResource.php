<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * AuditLog Resource
 *
 * Transforms AuditLog model data for API responses.
 * Includes audit details, user information, and change tracking.
 *
 * @package App\Http\Resources
 * @mixin \App\Models\AuditLog
 */
class AuditLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'user_id' => $this->when(
                !$this->relationLoaded('user'),
                fn () => $this->user_id
            ),
            'event' => $this->event,
            'auditable_type' => $this->auditable_type,
            'auditable_id' => $this->auditable_id,
            'auditable' => $this->when(
                $this->relationLoaded('auditable') && $this->auditable !== null,
                fn () => $this->getAuditableResource()
            ),
            'old_values' => $this->old_values ?? [],
            'new_values' => $this->new_values ?? [],
            'changes' => $this->when(
                !empty($this->old_values) || !empty($this->new_values),
                fn () => $this->getChanges()
            ),
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Get the appropriate resource for the auditable model.
     *
     * @return mixed
     */
    protected function getAuditableResource(): mixed
    {
        if (!$this->auditable) {
            return null;
        }

        return match (get_class($this->auditable)) {
            \App\Models\User::class => new UserResource($this->auditable),
            \App\Models\Role::class => new RoleResource($this->auditable),
            \App\Models\Permission::class => new PermissionResource($this->auditable),
            default => [
                'type' => class_basename($this->auditable),
                'id' => $this->auditable->getKey(),
            ],
        };
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return [
            'meta' => [
                'timestamp' => now()->toIso8601String(),
            ],
        ];
    }
}
