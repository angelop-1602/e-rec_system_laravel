<?php

namespace Database\Factories;

use App\Models\Protocol;
use App\Models\ProtocolReviewCycle;
use App\Models\ProtocolSubmission;
use App\ProtocolReviewCycleStatus;
use App\SubmissionKind;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProtocolReviewCycle>
 */
class ProtocolReviewCycleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'protocol_id' => Protocol::factory()->submitted(),
            'protocol_submission_id' => ProtocolSubmission::factory(),
            'protocol_version_id' => null,
            'cycle_number' => 1,
            'submission_kind' => SubmissionKind::Initial,
            'review_route' => null,
            'status' => ProtocolReviewCycleStatus::Submitted,
            'started_at' => now(),
            'completed_at' => null,
            'due_at' => null,
            'meeting_date' => null,
            'decision_due_at' => null,
            'notification_sent_at' => null,
            'closed_at' => null,
            'metadata' => [],
        ];
    }
}
