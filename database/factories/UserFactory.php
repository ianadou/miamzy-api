<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->e164PhoneNumber(),
            'password' => Hash::make(fake()->password()),
            'role' => Role::Client,
        ];
    }

    public function courier(): self
    {
        return $this->state(['role' => Role::Courier]);
    }

    public function admin(): self
    {
        return $this->state(['role' => Role::Admin]);
    }
}
