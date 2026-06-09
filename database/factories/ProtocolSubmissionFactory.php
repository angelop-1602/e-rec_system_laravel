<?php

namespace Database\Factories;

use App\Models\Protocol;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
use App\ProtocolSubmissionStatus;
use App\SubmissionKind;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProtocolSubmission>
 */
class ProtocolSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'protocol_id' => Protocol::factory(),
            'previous_protocol_submission_id' => null,
            'protocol_version_id' => null,
            'submission_kind' => SubmissionKind::Initial,
            'submission_number' => 1,
            'protocol_version_number' => 1,
            'status' => ProtocolSubmissionStatus::Open,
            'payload' => [
                'title' => fake()->sentence(6),
                'piName' => fake()->name(),
                'piEmailAddress' => fake()->safeEmail(),
                'studyType' => 'human',
            ],
            'submitted_by_rec_submitter_id' => RecSubmitter::factory(),
            'submitted_by_user_id' => null,
            'submitted_at' => now(),
            'closed_at' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'status' => ProtocolSubmissionStatus::Closed,
            'closed_at' => now(),
        ]);
    }
}
