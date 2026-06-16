<?php

namespace Database\Factories;

use App\Models\Protocol;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\ReviewAssignmentStatus;
use App\ReviewKind;
use App\ReviewRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReviewAssignment>
 */
class ReviewAssignmentFactory extends Factory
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
            'reviewer_id' => User::factory(),
            'assigned_by' => User::factory(),
            'review_route' => ReviewRoute::Expedited,
            'review_kind' => ReviewKind::Form06BHuman,
            'status' => ReviewAssignmentStatus::Assigned,
            'due_at' => now()->addDays(15),
            'submitted_at' => null,
        ];
    }
}
