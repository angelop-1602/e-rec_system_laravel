<?php

namespace Database\Factories;

use App\Models\Protocol;
use App\Models\RecSubmitter;
use App\ProtocolStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Protocol>
 */
class ProtocolFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rec_submitter_id' => RecSubmitter::factory(),
            'protocol_code' => null,
            'title' => fake()->sentence(6),
            'short_title' => fake()->words(3, true),
            'status' => ProtocolStatus::PendingEmailVerification,
            'review_route' => null,
            'current_submission_id' => null,
            'current_review_cycle_id' => null,
            'involves_human_participants' => true,
            'is_animal_study' => false,
            'submitted_at' => null,
            'email_verified_at' => null,
            'decision_at' => null,
            'archived_at' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'protocol_code' => 'SPUP_'.now()->format('Y').'_'.fake()->unique()->numberBetween(1000, 9999).'_EXP_PI',
            'status' => ProtocolStatus::Submitted,
            'submitted_at' => now(),
            'email_verified_at' => now(),
        ]);
    }
}
