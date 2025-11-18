<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Role Seeder
 *
 * Seeds the database with default roles and assigns appropriate permissions.
 * Creates a hierarchical role structure with different access levels.
 */
class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        // Clear cache to avoid conflicts
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Use transaction for data integrity
        DB::transaction(function (): void {
            $this->createSuperAdminRole();
            $this->createAdminRole();
            $this->createManagerRole();
            $this->createUserRole();
        });

        $this->command->info('Roles seeded successfully.');
    }

    /**
     * Create Super Admin role with all permissions.
     *
     * @return void
     */
    private function createSuperAdminRole(): void
    {
        $role = Role::updateOrCreate(
            ['name' => 'super-admin'],
            [
                'slug' => 'super-admin',
                'description' => 'Super Administrator with full system access',
                'level' => 1000,
                'is_system_role' => true,
                'guard_name' => 'web',
            ]
        );

        // Assign all permissions to super admin
        $permissions = Permission::all();
        $role->syncPermissions($permissions);

        $this->command->info("Created role: {$role->name} with {$permissions->count()} permissions");
    }

    /**
     * Create Admin role with management permissions.
     *
     * @return void
     */
    private function createAdminRole(): void
    {
        $role = Role::updateOrCreate(
            ['name' => 'admin'],
            [
                'slug' => 'admin',
                'description' => 'Administrator with user and role management access',
                'level' => 900,
                'is_system_role' => true,
                'guard_name' => 'web',
            ]
        );

        // Assign specific permissions to admin
        $permissionNames = [
            // User Management
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.restore',

            // Role Management
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.assign-permissions',

            // Permission Management
            'permissions.view',

            // Audit & Activity
            'audit-logs.view',
            'activities.view',
            'activities.export',

            // Profile Management
            'profile.view',
            'profile.update',
            'profile.change-password',
        ];

        $permissions = Permission::whereIn('name', $permissionNames)->get();
        $role->syncPermissions($permissions);

        $this->command->info("Created role: {$role->name} with {$permissions->count()} permissions");
    }

    /**
     * Create Manager role with limited management permissions.
     *
     * @return void
     */
    private function createManagerRole(): void
    {
        $role = Role::updateOrCreate(
            ['name' => 'manager'],
            [
                'slug' => 'manager',
                'description' => 'Manager with limited user management access',
                'level' => 500,
                'is_system_role' => false,
                'guard_name' => 'web',
            ]
        );

        // Assign specific permissions to manager
        $permissionNames = [
            // User Management (limited)
            'users.view',
            'users.update',

            // View roles and permissions
            'roles.view',
            'permissions.view',

            // Activities
            'activities.view',
            'activities.export',

            // Profile Management
            'profile.view',
            'profile.update',
            'profile.change-password',
        ];

        $permissions = Permission::whereIn('name', $permissionNames)->get();
        $role->syncPermissions($permissions);

        $this->command->info("Created role: {$role->name} with {$permissions->count()} permissions");
    }

    /**
     * Create basic User role with minimal permissions.
     *
     * @return void
     */
    private function createUserRole(): void
    {
        $role = Role::updateOrCreate(
            ['name' => 'user'],
            [
                'slug' => 'user',
                'description' => 'Basic user with profile access only',
                'level' => 100,
                'is_system_role' => true,
                'guard_name' => 'web',
            ]
        );

        // Assign minimal permissions to regular users
        $permissionNames = [
            'profile.view',
            'profile.update',
            'profile.change-password',
        ];

        $permissions = Permission::whereIn('name', $permissionNames)->get();
        $role->syncPermissions($permissions);

        $this->command->info("Created role: {$role->name} with {$permissions->count()} permissions");
    }
}
