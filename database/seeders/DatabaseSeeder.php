<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Database Seeder
 *
 * Main seeder that orchestrates all database seeding operations.
 * Seeds are run in a specific order to maintain referential integrity.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run(): void
    {
        $this->command->info('Starting database seeding...');

        // Seed in the correct order to maintain data integrity
        $this->call([
            PermissionSeeder::class,  // 1. Create permissions first
            RoleSeeder::class,        // 2. Create roles and assign permissions
            UserSeeder::class,        // 3. Create users and assign roles
        ]);

        $this->command->info('Database seeding completed successfully!');
        $this->command->newLine();
        $this->command->info('Test user credentials:');
        $this->command->info('Super Admin: superadmin@example.com / Admin@123');
        $this->command->info('Admin: admin@example.com / Admin@123');
        $this->command->info('Manager: manager@example.com / Manager@123');
        $this->command->info('User: user@example.com / User@123');
    }
}
