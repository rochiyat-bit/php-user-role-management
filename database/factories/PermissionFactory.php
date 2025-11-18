<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Permission Factory
 *
 * Generates permission data for testing and development.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Permission::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $action = fake()->randomElement(['view', 'create', 'update', 'delete', 'manage', 'export']);
        $resource = fake()->randomElement(['users', 'roles', 'permissions', 'reports', 'settings', 'content']);
        $name = "{$resource}.{$action}";

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'group_name' => ucfirst($resource) . ' Management',
            'guard_name' => 'web',
        ];
    }

    /**
     * Set a specific group for the permission.
     *
     * @param string $group
     * @return static
     */
    public function inGroup(string $group): static
    {
        return $this->state(fn (array $attributes): array => [
            'group_name' => $group,
        ]);
    }

    /**
     * Set a specific name for the permission.
     *
     * @param string $name
     * @return static
     */
    public function withName(string $name): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => $name,
            'slug' => Str::slug($name),
        ]);
    }

    /**
     * Create a permission without a group.
     *
     * @return static
     */
    public function withoutGroup(): static
    {
        return $this->state(fn (array $attributes): array => [
            'group_name' => null,
        ]);
    }
}
