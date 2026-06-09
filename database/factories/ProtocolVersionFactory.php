<?php

namespace Database\Factories;

use App\Models\Protocol;
use App\Models\ProtocolVersion;
use App\ProtocolVersionStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProtocolVersion>
 */
class ProtocolVersionFactory extends Factory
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
            'protocol_submission_id' => null,
            'version_number' => 1,
            'previous_protocol_version_id' => null,
            'next_protocol_version_id' => null,
            'status' => ProtocolVersionStatus::Pending,
            'approved_at' => null,
            'metadata' => [],
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => ProtocolVersionStatus::Approved,
            'approved_at' => now(),
        ]);
    }
}
