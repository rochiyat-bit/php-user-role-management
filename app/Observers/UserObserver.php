<?php

declare(strict_types=1);

namespace App\Observers;

use App\Jobs\SendWelcomeEmail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * User Observer
 *
 * Observes User model events and performs actions like sending welcome emails,
 * logging changes, and ensuring data integrity.
 */
class UserObserver
{
    /**
     * Handle the User "creating" event.
     *
     * Ensures UUID is set before creating the user.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function creating(User $user): void
    {
        // Ensure UUID is set
        if (empty($user->uuid)) {
            $user->uuid = (string) Str::uuid();
        }

        Log::info('Creating new user', [
            'username' => $user->username,
            'email' => $user->email,
        ]);
    }

    /**
     * Handle the User "created" event.
     *
     * Sends a welcome email notification to the newly created user.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function created(User $user): void
    {
        Log::info('User created successfully', [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'email' => $user->email,
        ]);

        // Dispatch welcome email job
        // Only send if the user has a verified email or is active
        if ($user->status === 'active') {
            SendWelcomeEmail::dispatch($user)
                ->onQueue('emails')
                ->delay(now()->addSeconds(5)); // Small delay to ensure transaction is committed

            Log::info('Welcome email queued', [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);
        }
    }

    /**
     * Handle the User "updating" event.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function updating(User $user): void
    {
        // Log important changes
        if ($user->isDirty('status')) {
            Log::info('User status changing', [
                'id' => $user->id,
                'old_status' => $user->getOriginal('status'),
                'new_status' => $user->status,
            ]);
        }

        if ($user->isDirty('email')) {
            Log::warning('User email changing', [
                'id' => $user->id,
                'old_email' => $user->getOriginal('email'),
                'new_email' => $user->email,
            ]);
        }
    }

    /**
     * Handle the User "updated" event.
     *
     * Logs changes when user status is updated.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function updated(User $user): void
    {
        $changes = $user->getChanges();

        if (array_key_exists('status', $changes)) {
            Log::info('User status updated', [
                'id' => $user->id,
                'email' => $user->email,
                'old_status' => $user->getOriginal('status'),
                'new_status' => $user->status,
                'changed_at' => now(),
            ]);

            // Log to audit if status changed
            if ($user->wasChanged('status')) {
                activity()
                    ->causedBy(auth()->user() ?? $user)
                    ->performedOn($user)
                    ->withProperties([
                        'old_status' => $user->getOriginal('status'),
                        'new_status' => $user->status,
                    ])
                    ->log('User status changed');
            }
        }

        Log::info('User updated', [
            'id' => $user->id,
            'changed_fields' => array_keys($changes),
        ]);
    }

    /**
     * Handle the User "deleting" event.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function deleting(User $user): void
    {
        Log::warning('User being deleted', [
            'id' => $user->id,
            'email' => $user->email,
            'is_soft_delete' => $user->isForceDeleting() ? 'no' : 'yes',
        ]);
    }

    /**
     * Handle the User "deleted" event.
     *
     * Logs user deletion.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function deleted(User $user): void
    {
        Log::warning('User deleted', [
            'id' => $user->id,
            'email' => $user->email,
            'deleted_at' => $user->deleted_at,
            'deleted_by' => auth()->id(),
        ]);

        // Log to audit
        activity()
            ->causedBy(auth()->user() ?? $user)
            ->performedOn($user)
            ->withProperties([
                'email' => $user->email,
                'username' => $user->username,
            ])
            ->log('User deleted');
    }

    /**
     * Handle the User "restored" event.
     *
     * Logs user restoration.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function restored(User $user): void
    {
        Log::info('User restored', [
            'id' => $user->id,
            'email' => $user->email,
            'restored_at' => now(),
            'restored_by' => auth()->id(),
        ]);

        // Log to audit
        activity()
            ->causedBy(auth()->user() ?? $user)
            ->performedOn($user)
            ->withProperties([
                'email' => $user->email,
                'username' => $user->username,
            ])
            ->log('User restored');
    }

    /**
     * Handle the User "force deleted" event.
     *
     * Logs permanent user deletion.
     *
     * @param \App\Models\User $user
     * @return void
     */
    public function forceDeleted(User $user): void
    {
        Log::critical('User permanently deleted', [
            'id' => $user->id,
            'email' => $user->email,
            'deleted_by' => auth()->id(),
        ]);

        // Log to audit
        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'email' => $user->email,
                'username' => $user->username,
                'user_id' => $user->id,
            ])
            ->log('User permanently deleted');
    }
}
