<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '26097'.fake()->unique()->numerify('#######'),
            'email_verified_at' => now(),
            'password' => 'password',
            'pin' => '1234',
            'failed_pin_attempts' => 0,
            'pin_locked_until' => null,
            'user_type' => 'customer',
            'role' => null,
            'status' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function staffAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_type' => 'staff',
            'role' => 'super_admin',
        ]);
    }
}
