<?php

namespace Database\Factories;

use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\ProtocolSubmission;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolFileStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProtocolFile>
 */
class ProtocolFileFactory extends Factory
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
            'protocol_submission_id' => ProtocolSubmission::factory(),
            'protocol_version_id' => null,
            'protocol_review_cycle_id' => null,
            'disk' => 'rec',
            'path' => 'rec_storage/rec_submissions/'.now()->format('Y/m_F').'/SPUP_'.now()->format('Y').'_'.fake()->unique()->numberBetween(1000, 9999).'_SR_NC/submissions/SUB_001_INITIAL_'.now()->toDateString().'/submitted_files/'.fake()->uuid().'.pdf',
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 500_000),
            'category' => ProtocolFileCategory::ProtocolDocument,
            'folder_type' => ProtocolFileFolder::SubmittedFiles,
            'slot_key' => 'researchProposal',
            'document_type' => 'researchProposal',
            'version_label' => 'V1',
            'status' => ProtocolFileStatus::Active,
            'uploaded_by_rec_submitter_id' => null,
            'uploaded_by_user_id' => null,
        ];
    }
}
