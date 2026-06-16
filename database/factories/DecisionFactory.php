<?php

namespace Database\Factories;

use App\DecisionResult;
use App\Models\Decision;
use App\Models\Protocol;
use App\Models\ProtocolSubmission;
use App\Models\User;
use App\ReviewRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Decision>
 */
class DecisionFactory extends Factory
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
            'protocol_review_cycle_id' => null,
            'protocol_submission_id' => ProtocolSubmission::factory(),
            'review_route' => ReviewRoute::Expedited,
            'decision_result' => DecisionResult::Approved,
            'decided_by' => User::factory(),
            'meeting_date' => null,
            'decision_date' => now()->toDateString(),
            'summary' => fake()->sentence(),
            'payload' => [],
            'issued_at' => null,
        ];
    }
}
