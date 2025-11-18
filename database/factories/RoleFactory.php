<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Role Factory
 *
 * Generates role data for testing and development.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Role>
 */
class RoleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Role::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->jobTitle();

        return [
            'name' => Str::slug($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'level' => fake()->numberBetween(100, 900),
            'is_system_role' => false,
            'guard_name' => 'web',
        ];
    }

    /**
     * Indicate that the role is a system role.
     *
     * @return static
     */
    public function systemRole(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_system_role' => true,
        ]);
    }

    /**
     * Indicate that the role is a custom role.
     *
     * @return static
     */
    public function customRole(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_system_role' => false,
        ]);
    }

    /**
     * Set a specific level for the role.
     *
     * @param int $level
     * @return static
     */
    public function withLevel(int $level): static
    {
        return $this->state(fn (array $attributes): array => [
            'level' => $level,
        ]);
    }

    /**
     * Set a specific name for the role.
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
}
