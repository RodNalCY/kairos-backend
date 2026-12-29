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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_verified' => false,
            'verified_at' => null,
            'bio' => null,
            'avatar_url' => null,
            'intent' => null,
            'interests' => [],
            'social_links' => [],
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

    public function withCompletedProfile(): static
    {
        return $this->state(fn (array $attributes) => [
            'bio' => 'Tomando un café y abierto a conversar.',
            'intent' => 'amistad',
            'interests' => ['Café', 'Música en vivo', 'Tecnología'],
            'social_links' => [
                'instagram' => '@kairos.user',
            ],
        ]);
    }

    public function identityVerified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => true,
            'verified_at' => now(),
        ]);
    }
}
