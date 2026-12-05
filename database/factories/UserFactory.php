<?php

namespace Database\Factories;

use App\Enums\UserRole;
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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => fake()->randomElement(UserRole::cases()),
        ];
    }

    public function withRole(UserRole $role): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $role,
        ]);
    }
    public function admin(): static
    {
        return $this->withRole(UserRole::Admin);
    }
    public function candidate(): static
    {
        return $this->withRole(UserRole::Candidate);
    }
    public function HR(): static
    {
        return $this->withRole(UserRole::HR);
    }
    public function owner(): static
    {
        return $this->withRole(UserRole::Owner);
    }
}
