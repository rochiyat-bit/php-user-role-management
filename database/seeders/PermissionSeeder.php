<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Permission Seeder
 *
 * Seeds the database with default permissions organized by module.
 * Permissions are grouped to make them easier to manage and assign to roles.
 */
class PermissionSeeder extends Seeder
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
            $this->createPermissions();
        });

        $this->command->info('Permissions seeded successfully.');
    }

    /**
     * Create all permissions organized by module.
     *
     * @return void
     */
    private function createPermissions(): void
    {
        $permissions = [
            // User Management Permissions
            'User Management' => [
                [
                    'name' => 'users.view',
                    'slug' => 'users-view',
                    'description' => 'View users and their details',
                ],
                [
                    'name' => 'users.create',
                    'slug' => 'users-create',
                    'description' => 'Create new users',
                ],
                [
                    'name' => 'users.update',
                    'slug' => 'users-update',
                    'description' => 'Update existing users',
                ],
                [
                    'name' => 'users.delete',
                    'slug' => 'users-delete',
                    'description' => 'Soft delete users',
                ],
                [
                    'name' => 'users.restore',
                    'slug' => 'users-restore',
                    'description' => 'Restore soft deleted users',
                ],
                [
                    'name' => 'users.force-delete',
                    'slug' => 'users-force-delete',
                    'description' => 'Permanently delete users',
                ],
            ],

            // Role Management Permissions
            'Role Management' => [
                [
                    'name' => 'roles.view',
                    'slug' => 'roles-view',
                    'description' => 'View roles and their details',
                ],
                [
                    'name' => 'roles.create',
                    'slug' => 'roles-create',
                    'description' => 'Create new roles',
                ],
                [
                    'name' => 'roles.update',
                    'slug' => 'roles-update',
                    'description' => 'Update existing roles',
                ],
                [
                    'name' => 'roles.delete',
                    'slug' => 'roles-delete',
                    'description' => 'Delete roles',
                ],
                [
                    'name' => 'roles.assign-permissions',
                    'slug' => 'roles-assign-permissions',
                    'description' => 'Assign permissions to roles',
                ],
            ],

            // Permission Management Permissions
            'Permission Management' => [
                [
                    'name' => 'permissions.view',
                    'slug' => 'permissions-view',
                    'description' => 'View permissions and their details',
                ],
                [
                    'name' => 'permissions.create',
                    'slug' => 'permissions-create',
                    'description' => 'Create new permissions',
                ],
                [
                    'name' => 'permissions.update',
                    'slug' => 'permissions-update',
                    'description' => 'Update existing permissions',
                ],
                [
                    'name' => 'permissions.delete',
                    'slug' => 'permissions-delete',
                    'description' => 'Delete permissions',
                ],
            ],

            // Audit & Activity Permissions
            'Audit & Activity' => [
                [
                    'name' => 'audit-logs.view',
                    'slug' => 'audit-logs-view',
                    'description' => 'View audit logs',
                ],
                [
                    'name' => 'activities.view',
                    'slug' => 'activities-view',
                    'description' => 'View user activities',
                ],
                [
                    'name' => 'activities.export',
                    'slug' => 'activities-export',
                    'description' => 'Export activity reports',
                ],
            ],

            // Profile Management Permissions
            'Profile Management' => [
                [
                    'name' => 'profile.view',
                    'slug' => 'profile-view',
                    'description' => 'View own profile',
                ],
                [
                    'name' => 'profile.update',
                    'slug' => 'profile-update',
                    'description' => 'Update own profile',
                ],
                [
                    'name' => 'profile.change-password',
                    'slug' => 'profile-change-password',
                    'description' => 'Change own password',
                ],
            ],
        ];

        foreach ($permissions as $groupName => $groupPermissions) {
            foreach ($groupPermissions as $permissionData) {
                Permission::updateOrCreate(
                    ['name' => $permissionData['name']],
                    [
                        'slug' => $permissionData['slug'],
                        'description' => $permissionData['description'],
                        'group_name' => $groupName,
                        'guard_name' => 'web',
                    ]
                );

                $this->command->info("Created permission: {$permissionData['name']}");
            }
        }
    }
}
