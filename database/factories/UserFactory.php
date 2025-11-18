<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * User Factory
 *
 * Generates realistic user data for testing and development.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     *
     * @var string|null
     */
    protected static ?string $password = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();
        $username = strtolower($firstName . $lastName . fake()->numberBetween(1, 999));

        return [
            'uuid' => (string) Str::uuid(),
            'username' => $username,
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => fake()->boolean(70) ? fake()->phoneNumber() : null,
            'avatar' => null,
            'status' => fake()->randomElement(['active', 'inactive', 'suspended']),
            'email_verified_at' => fake()->boolean(80) ? now() : null,
            'last_login_at' => fake()->boolean(60) ? fake()->dateTimeBetween('-30 days', 'now') : null,
            'last_login_ip' => fake()->boolean(60) ? fake()->ipv4() : null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user should be active.
     *
     * @return static
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the user should be inactive.
     *
     * @return static
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'inactive',
        ]);
    }

    /**
     * Indicate that the user should be suspended.
     *
     * @return static
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'suspended',
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     *
     * @return static
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be verified.
     *
     * @return static
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Indicate that the user has logged in recently.
     *
     * @return static
     */
    public function recentlyLoggedIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_login_at' => fake()->dateTimeBetween('-7 days', 'now'),
            'last_login_ip' => fake()->ipv4(),
        ]);
    }
}
