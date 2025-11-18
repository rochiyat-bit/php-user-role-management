<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Permissions\PermissionController;
use App\Http\Controllers\Api\Roles\RoleController;
use App\Http\Controllers\Api\Roles\RolePermissionController;
use App\Http\Controllers\Api\Roles\RoleUserController;
use App\Http\Controllers\Api\Users\UserActivityController;
use App\Http\Controllers\Api\Users\UserController;
use App\Http\Controllers\Api\Users\UserPermissionController;
use App\Http\Controllers\Api\Users\UserProfileController;
use App\Http\Controllers\Api\Users\UserRoleController;
use Illuminate\Support\Facades\Route;

/**
 * API Routes
 *
 * This file contains all API routes for the Laravel RBAC system.
 * Routes are organized by resource and protected with appropriate middleware.
 */

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
|
| These routes are publicly accessible without authentication.
|
*/

// Authentication Routes
Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login');

    Route::post('/register', [RegisterController::class, 'register'])
        ->middleware('throttle:3,1')
        ->name('register');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:3,1')
        ->name('forgot-password');

    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:3,1')
        ->name('reset-password');
});

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
|
| These routes require authentication via Laravel Sanctum.
|
*/

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {

    // Authentication Routes (Protected)
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');
        Route::get('/me', [UserProfileController::class, 'show'])->name('me');
    });

    /*
    |--------------------------------------------------------------------------
    | User Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('users')->name('users.')->group(function (): void {
        // User CRUD Operations
        Route::get('/', [UserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('index');

        Route::post('/', [UserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('store');

        Route::get('/{user}', [UserController::class, 'show'])
            ->middleware('permission:users.view')
            ->name('show');

        Route::put('/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.update')
            ->name('update');

        Route::delete('/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('destroy');

        Route::post('/{user}/restore', [UserController::class, 'restore'])
            ->middleware('permission:users.restore')
            ->name('restore');

        Route::delete('/{user}/force-delete', [UserController::class, 'forceDelete'])
            ->middleware('permission:users.force-delete')
            ->name('force-delete');

        // User Role Management
        Route::prefix('{user}/roles')->name('roles.')->group(function (): void {
            Route::get('/', [UserRoleController::class, 'index'])
                ->middleware('permission:users.view')
                ->name('index');

            Route::post('/', [UserRoleController::class, 'store'])
                ->middleware('permission:roles.assign-permissions')
                ->name('store');

            Route::delete('/{role}', [UserRoleController::class, 'destroy'])
                ->middleware('permission:roles.assign-permissions')
                ->name('destroy');
        });

        // User Permission Management
        Route::prefix('{user}/permissions')->name('permissions.')->group(function (): void {
            Route::get('/', [UserPermissionController::class, 'index'])
                ->middleware('permission:users.view')
                ->name('index');

            Route::post('/', [UserPermissionController::class, 'store'])
                ->middleware('permission:roles.assign-permissions')
                ->name('store');

            Route::delete('/{permission}', [UserPermissionController::class, 'destroy'])
                ->middleware('permission:roles.assign-permissions')
                ->name('destroy');
        });

        // User Activities
        Route::get('/{user}/activities', [UserActivityController::class, 'index'])
            ->middleware('permission:activities.view')
            ->name('activities.index');
    });

    /*
    |--------------------------------------------------------------------------
    | Role Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('roles')->name('roles.')->group(function (): void {
        // Role CRUD Operations
        Route::get('/', [RoleController::class, 'index'])
            ->middleware('permission:roles.view')
            ->name('index');

        Route::post('/', [RoleController::class, 'store'])
            ->middleware('permission:roles.create')
            ->name('store');

        Route::get('/{role}', [RoleController::class, 'show'])
            ->middleware('permission:roles.view')
            ->name('show');

        Route::put('/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.update')
            ->name('update');

        Route::delete('/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.delete')
            ->name('destroy');

        // Role Permission Management
        Route::prefix('{role}/permissions')->name('permissions.')->group(function (): void {
            Route::get('/', [RolePermissionController::class, 'index'])
                ->middleware('permission:roles.view')
                ->name('index');

            Route::post('/', [RolePermissionController::class, 'store'])
                ->middleware('permission:roles.assign-permissions')
                ->name('store');

            Route::put('/', [RolePermissionController::class, 'sync'])
                ->middleware('permission:roles.assign-permissions')
                ->name('sync');

            Route::delete('/{permission}', [RolePermissionController::class, 'destroy'])
                ->middleware('permission:roles.assign-permissions')
                ->name('destroy');
        });

        // Role Users
        Route::get('/{role}/users', [RoleUserController::class, 'index'])
            ->middleware('permission:roles.view')
            ->name('users.index');
    });

    /*
    |--------------------------------------------------------------------------
    | Permission Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('permissions')->name('permissions.')->group(function (): void {
        // Permission CRUD Operations
        Route::get('/', [PermissionController::class, 'index'])
            ->middleware('permission:permissions.view')
            ->name('index');

        Route::post('/', [PermissionController::class, 'store'])
            ->middleware('permission:permissions.create')
            ->name('store');

        Route::get('/grouped', [PermissionController::class, 'grouped'])
            ->middleware('permission:permissions.view')
            ->name('grouped');

        Route::get('/{permission}', [PermissionController::class, 'show'])
            ->middleware('permission:permissions.view')
            ->name('show');

        Route::put('/{permission}', [PermissionController::class, 'update'])
            ->middleware('permission:permissions.update')
            ->name('update');

        Route::delete('/{permission}', [PermissionController::class, 'destroy'])
            ->middleware('permission:permissions.delete')
            ->name('destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Audit Log Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('audit-logs')->name('audit-logs.')->group(function (): void {
        Route::get('/', [AuditLogController::class, 'index'])
            ->middleware('permission:audit-logs.view')
            ->name('index');

        Route::get('/{auditLog}', [AuditLogController::class, 'show'])
            ->middleware('permission:audit-logs.view')
            ->name('show');
    });

    /*
    |--------------------------------------------------------------------------
    | Profile Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('profile')->name('profile.')->group(function (): void {
        Route::get('/', [UserProfileController::class, 'show'])
            ->middleware('permission:profile.view')
            ->name('show');

        Route::put('/', [UserProfileController::class, 'update'])
            ->middleware('permission:profile.update')
            ->name('update');

        Route::put('/change-password', [UserProfileController::class, 'changePassword'])
            ->middleware('permission:profile.change-password')
            ->name('change-password');
    });
});
