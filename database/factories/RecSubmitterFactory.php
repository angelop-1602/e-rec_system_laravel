<?php

namespace Database\Factories;

use App\Models\RecSubmitter;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<RecSubmitter>
 */
class RecSubmitterFactory extends Factory
{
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
            'contact_number' => fake()->phoneNumber(),
            'institution' => fake()->company(),
            'department' => fake()->randomElement(['Nursing', 'Education', 'Arts and Sciences', 'Graduate School']),
            'email_verified_at' => null,
            'tracking_code' => null,
            'tracking_pin_hash' => null,
            'tracking_credentials_generated_at' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => now(),
            'tracking_code' => 'REC-'.now()->format('Y').'-'.Str::upper(fake()->unique()->bothify('????####')),
            'tracking_pin_hash' => Hash::make('123456'),
            'tracking_credentials_generated_at' => now(),
        ]);
    }
}
