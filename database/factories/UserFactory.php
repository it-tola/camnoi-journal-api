<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'given_name' => fake()->firstName(),
            'family_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'orcid' => sprintf(
                '%04d-%04d-%04d-%03d%s',
                fake()->numberBetween(0, 9999),
                fake()->numberBetween(0, 9999),
                fake()->numberBetween(0, 9999),
                fake()->numberBetween(0, 999),
                fake()->randomElement(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'X']),
            ),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
