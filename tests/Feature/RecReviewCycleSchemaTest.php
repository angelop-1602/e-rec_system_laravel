<?php

use App\DecisionResult;
use App\Models\Decision;
use App\Models\Protocol;
use App\Models\ProtocolReviewCycle;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolReviewCycleStatus;
use App\ProtocolSubmissionStatus;
use App\ProtocolVersionStatus;
use App\ReviewAssignmentStatus;
use App\ReviewRoute;
use App\SubmissionKind;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('review cycle schema links every review artifact to a specific submission process', function () {
    foreach ([
        'protocol_review_cycles',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    foreach ([
        'current_review_cycle_id',
    ] as $column) {
        expect(Schema::hasColumn('protocols', $column))->toBeTrue();
    }

    foreach ([
        'protocol_review_cycle_id',
    ] as $column) {
        expect(Schema::hasColumn('protocol_files', $column))->toBeTrue()
            ->and(Schema::hasColumn('review_assignments', $column))->toBeTrue()
            ->and(Schema::hasColumn('review_submissions', $column))->toBeTrue()
            ->and(Schema::hasColumn('decisions', $column))->toBeTrue()
            ->and(Schema::hasColumn('decision_documents', $column))->toBeTrue()
            ->and(Schema::hasColumn('workflow_events', $column))->toBeTrue()
            ->and(Schema::hasColumn('completeness_screening_sessions', $column))->toBeTrue()
            ->and(Schema::hasColumn('completeness_screening_items', $column))->toBeTrue()
            ->and(Schema::hasColumn('completeness_screening_item_responses', $column))->toBeTrue();
    }
});

test('one protocol can keep separate review cycles for initial and resubmission processes', function () {
    $submitter = RecSubmitter::factory()->verified()->create();
    $protocol = Protocol::factory()
        ->submitted()
        ->for($submitter, 'submitter')
        ->create([
            'review_route' => ReviewRoute::Expedited,
        ]);
    $reviewer = User::factory()->create();

    [$initialSubmission, $initialCycle] = createCycleForProtocol(
        protocol: $protocol,
        submitter: $submitter,
        submissionKind: SubmissionKind::Initial,
        submissionNumber: 1,
        versionNumber: 1,
        cycleNumber: 1,
    );

    [$resubmission, $resubmissionCycle] = createCycleForProtocol(
        protocol: $protocol,
        submitter: $submitter,
        submissionKind: SubmissionKind::Resubmission,
        submissionNumber: 2,
        versionNumber: 2,
        cycleNumber: 2,
        previousSubmission: $initialSubmission,
    );

    $protocol->forceFill([
        'current_submission_id' => $resubmission->id,
        'current_review_cycle_id' => $resubmissionCycle->id,
        'current_protocol_version_id' => $resubmission->protocol_version_id,
    ])->save();

    $initialAssignment = ReviewAssignment::factory()
        ->for($protocol)
        ->for($initialCycle, 'reviewCycle')
        ->create([
            'reviewer_id' => $reviewer->id,
            'review_route' => ReviewRoute::Expedited,
            'status' => ReviewAssignmentStatus::Submitted,
        ]);
    $resubmissionAssignment = ReviewAssignment::factory()
        ->for($protocol)
        ->for($resubmissionCycle, 'reviewCycle')
        ->create([
            'reviewer_id' => $reviewer->id,
            'review_route' => ReviewRoute::Expedited,
            'status' => ReviewAssignmentStatus::Assigned,
        ]);

    $initialReview = $initialAssignment->submissions()->create([
        'protocol_review_cycle_id' => $initialCycle->id,
        'protocol_id' => $protocol->id,
        'reviewer_id' => $reviewer->id,
        'recommendation' => DecisionResult::MinorModificationsRequired,
        'payload' => ['summary' => 'Revise the consent form.'],
        'is_final' => true,
        'submitted_at' => now(),
    ]);

    $initialDecision = Decision::factory()
        ->for($protocol)
        ->for($initialCycle, 'reviewCycle')
        ->create([
            'protocol_submission_id' => $initialSubmission->id,
            'review_route' => ReviewRoute::Expedited,
            'decision_result' => DecisionResult::MinorModificationsRequired,
        ]);
    $resubmissionDecision = Decision::factory()
        ->for($protocol)
        ->for($resubmissionCycle, 'reviewCycle')
        ->create([
            'protocol_submission_id' => $resubmission->id,
            'review_route' => ReviewRoute::Expedited,
            'decision_result' => DecisionResult::Approved,
        ]);

    $initialDecision->documents()->create([
        'protocol_review_cycle_id' => $initialCycle->id,
        'protocol_id' => $protocol->id,
        'document_type' => 'form_08b_decision_notice',
        'disk' => 'rec',
        'path' => 'cycle-1-decision.pdf',
        'payload' => [],
        'generated_at' => now(),
    ]);

    $protocol->files()->create([
        'protocol_submission_id' => $resubmission->id,
        'protocol_version_id' => $resubmission->protocol_version_id,
        'protocol_review_cycle_id' => $resubmissionCycle->id,
        'disk' => 'rec',
        'path' => 'cycle-2/submitted_files/protocol-v2.pdf',
        'original_name' => 'protocol-v2.pdf',
        'mime_type' => 'application/pdf',
        'size' => 120,
        'category' => ProtocolFileCategory::ProtocolDocument,
        'folder_type' => ProtocolFileFolder::SubmittedFiles,
        'slot_key' => 'researchProposal',
        'document_type' => 'researchProposal',
        'version_label' => 'V2',
    ]);

    $protocol->workflowEvents()->create([
        'protocol_review_cycle_id' => $resubmissionCycle->id,
        'event_type' => 'chair_issued_decision',
        'to_status' => 'approved',
        'metadata' => [],
    ]);

    $protocol->refresh()->load([
        'currentReviewCycle',
        'reviewCycles.reviewAssignments',
        'reviewCycles.reviewSubmissions',
        'reviewCycles.decision.documents',
        'reviewCycles.files',
        'reviewCycles.workflowEvents',
    ]);

    expect($protocol->reviewCycles)->toHaveCount(2)
        ->and($protocol->currentReviewCycle->id)->toBe($resubmissionCycle->id)
        ->and($initialCycle->refresh()->status)->toBe(ProtocolReviewCycleStatus::UnderReview)
        ->and($initialCycle->reviewAssignments)->toHaveCount(1)
        ->and($initialCycle->reviewSubmissions)->toHaveCount(1)
        ->and($initialCycle->decision->id)->toBe($initialDecision->id)
        ->and($initialCycle->decision->documents)->toHaveCount(1)
        ->and($resubmissionCycle->reviewAssignments)->toHaveCount(1)
        ->and($resubmissionCycle->reviewAssignments->first()->id)->toBe($resubmissionAssignment->id)
        ->and($resubmissionCycle->decision->id)->toBe($resubmissionDecision->id)
        ->and($resubmissionCycle->files)->toHaveCount(1)
        ->and($resubmissionCycle->workflowEvents)->toHaveCount(1)
        ->and($initialReview->reviewCycle->id)->toBe($initialCycle->id);
});

/**
 * @return array{0: ProtocolSubmission, 1: ProtocolReviewCycle}
 */
function createCycleForProtocol(
    Protocol $protocol,
    RecSubmitter $submitter,
    SubmissionKind $submissionKind,
    int $submissionNumber,
    int $versionNumber,
    int $cycleNumber,
    ?ProtocolSubmission $previousSubmission = null,
): array {
    $submission = ProtocolSubmission::factory()
        ->for($protocol)
        ->for($submitter, 'submitter')
        ->create([
            'previous_protocol_submission_id' => $previousSubmission?->id,
            'submission_kind' => $submissionKind,
            'submission_number' => $submissionNumber,
            'protocol_version_number' => $versionNumber,
            'status' => ProtocolSubmissionStatus::Open,
        ]);

    $version = $protocol->protocolVersions()->create([
        'protocol_submission_id' => $submission->id,
        'version_number' => $versionNumber,
        'status' => ProtocolVersionStatus::Pending,
        'metadata' => [],
    ]);

    $submission->forceFill([
        'protocol_version_id' => $version->id,
        'protocol_version_number' => $version->version_number,
    ])->save();

    $cycle = ProtocolReviewCycle::factory()
        ->for($protocol)
        ->for($submission, 'submission')
        ->for($version, 'protocolVersion')
        ->create([
            'cycle_number' => $cycleNumber,
            'submission_kind' => $submissionKind,
            'review_route' => ReviewRoute::Expedited,
            'status' => ProtocolReviewCycleStatus::UnderReview,
            'started_at' => $submission->submitted_at,
        ]);

    return [$submission, $cycle];
}
