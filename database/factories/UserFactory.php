<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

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
            'username' => fake()->unique()->regexify('[a-zA-Z0-9_]{8,16}'),
            'password' => static::$password ??= Hash::make('FactoryPass123!'),
        ];
    }

    /**
     * Indicate that the user has the admin role.
     */
    public function admin(): static
    {
        return $this->afterMaking(function (User $user): void {
            $user->role = 'admin';
        });
    }
}
