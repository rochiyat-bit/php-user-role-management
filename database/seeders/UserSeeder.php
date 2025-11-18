<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * User Seeder
 *
 * Seeds the database with test users for development and testing.
 * Creates users with different roles for comprehensive testing.
 */
class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        // Use transaction for data integrity
        DB::transaction(function (): void {
            $this->createSuperAdminUser();
            $this->createAdminUser();
            $this->createManagerUser();
            $this->createRegularUser();
        });

        $this->command->info('Test users seeded successfully.');
    }

    /**
     * Create Super Admin test user.
     *
     * @return void
     */
    private function createSuperAdminUser(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'uuid' => (string) Str::uuid(),
                'username' => 'superadmin',
                'password' => 'Admin@123',
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'phone' => '+1234567890',
                'status' => 'active',
                'email_verified_at' => now(),
                'last_login_at' => now()->subDays(1),
                'last_login_ip' => '127.0.0.1',
            ]
        );

        // Assign Super Admin role
        $role = Role::where('name', 'super-admin')->first();
        if ($role) {
            $user->syncRoles([$role]);
        }

        $this->command->info("Created user: {$user->email} with role: super-admin");
    }

    /**
     * Create Admin test user.
     *
     * @return void
     */
    private function createAdminUser(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'uuid' => (string) Str::uuid(),
                'username' => 'admin',
                'password' => 'Admin@123',
                'first_name' => 'Admin',
                'last_name' => 'User',
                'phone' => '+1234567891',
                'status' => 'active',
                'email_verified_at' => now(),
                'last_login_at' => now()->subHours(2),
                'last_login_ip' => '127.0.0.1',
            ]
        );

        // Assign Admin role
        $role = Role::where('name', 'admin')->first();
        if ($role) {
            $user->syncRoles([$role]);
        }

        $this->command->info("Created user: {$user->email} with role: admin");
    }

    /**
     * Create Manager test user.
     *
     * @return void
     */
    private function createManagerUser(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'manager@example.com'],
            [
                'uuid' => (string) Str::uuid(),
                'username' => 'manager',
                'password' => 'Manager@123',
                'first_name' => 'Manager',
                'last_name' => 'User',
                'phone' => '+1234567892',
                'status' => 'active',
                'email_verified_at' => now(),
                'last_login_at' => now()->subHours(5),
                'last_login_ip' => '127.0.0.1',
            ]
        );

        // Assign Manager role
        $role = Role::where('name', 'manager')->first();
        if ($role) {
            $user->syncRoles([$role]);
        }

        $this->command->info("Created user: {$user->email} with role: manager");
    }

    /**
     * Create regular User test user.
     *
     * @return void
     */
    private function createRegularUser(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'uuid' => (string) Str::uuid(),
                'username' => 'user',
                'password' => 'User@123',
                'first_name' => 'Regular',
                'last_name' => 'User',
                'phone' => '+1234567893',
                'status' => 'active',
                'email_verified_at' => now(),
                'last_login_at' => now()->subMinutes(30),
                'last_login_ip' => '127.0.0.1',
            ]
        );

        // Assign User role
        $role = Role::where('name', 'user')->first();
        if ($role) {
            $user->syncRoles([$role]);
        }

        $this->command->info("Created user: {$user->email} with role: user");
    }
}
