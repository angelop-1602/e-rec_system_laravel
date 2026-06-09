<?php

use App\AppRole;
use App\DecisionDocumentType;
use App\Mail\PublicCorrectionRequestedMail;
use App\Mail\PublicDecisionIssuedMail;
use App\Models\Protocol;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolStatus;
use App\ProtocolVersionStatus;
use App\ReviewRoute;
use App\Services\Rec\RecStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('chair can view verified submissions only', function () {
    $chair = roleUser(AppRole::Chair);
    $verified = staffVerifiedProtocol();
    Protocol::factory()->create();

    $this->actingAs($chair)
        ->get(route('rec.chair.protocols.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/index')
            ->has('protocols', 1)
            ->where('protocols.0.id', $verified->id));
});

test('chair can return missing requirements', function () {
    Mail::fake();
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.screening.store', $protocol), [
            'action' => 'return_for_changes',
            'summary_note' => 'Upload the signed consent form.',
        ])->assertRedirect(route('rec.chair.protocols.show', $protocol));

    expect($protocol->refresh()->status)->toBe(ProtocolStatus::AwaitingMissingRequirements);
    Mail::assertSent(PublicCorrectionRequestedMail::class);
});

test('chair routes protocols by migrated REC workflow rules', function () {
    $chair = roleUser(AppRole::Chair);
    $animalProtocol = staffVerifiedProtocol([
        'involves_human_participants' => false,
        'is_animal_study' => true,
    ], [
        'studyType' => 'animal',
        'riskLevel' => 'not_applicable',
    ]);
    $fullBoardProtocol = staffVerifiedProtocol([], [
        'studyType' => 'human',
        'riskLevel' => 'more_than_minimal',
    ]);

    $this->actingAs($chair)->post(route('rec.chair.protocols.screening.store', $animalProtocol), [
        'action' => 'accept',
    ])->assertRedirect();

    $this->actingAs($chair)->post(route('rec.chair.protocols.screening.store', $fullBoardProtocol), [
        'action' => 'accept',
    ])->assertRedirect();

    expect($animalProtocol->refresh()->review_route)->toBe(ReviewRoute::Exempted)
        ->and($animalProtocol->status)->toBe(ProtocolStatus::ScreeningExemption)
        ->and($fullBoardProtocol->refresh()->review_route)->toBe(ReviewRoute::FullBoard)
        ->and($fullBoardProtocol->status)->toBe(ProtocolStatus::QueuedFullReview);
});

test('reviewer sees only assigned protocols and can submit review', function () {
    $reviewer = roleUser(AppRole::Reviewer);
    $otherReviewer = roleUser(AppRole::Reviewer);
    $assigned = ReviewAssignment::factory()->create([
        'reviewer_id' => $reviewer->id,
    ]);
    $otherAssignment = ReviewAssignment::factory()->create([
        'reviewer_id' => $otherReviewer->id,
    ]);

    $this->actingAs($reviewer)
        ->get(route('rec.reviewer.assignments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/reviewer/index')
            ->has('assignments', 1)
            ->where('assignments.0.id', $assigned->id));

    $this->actingAs($reviewer)
        ->get(route('rec.reviewer.assignments.show', $otherAssignment))
        ->assertForbidden();

    $this->actingAs($reviewer)
        ->post(route('rec.reviewer.assignments.reviews.store', $assigned), [
            'recommendation' => 'approved',
            'payload' => ['summary' => 'Ethically acceptable.'],
            'is_final' => true,
        ])->assertRedirect(route('rec.reviewer.assignments.show', $assigned));

    expect($assigned->refresh()->status->value)->toBe('submitted')
        ->and($assigned->submissions)->toHaveCount(1);
});

test('decision result must match review route', function () {
    Mail::fake();
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol([
        'review_route' => ReviewRoute::Expedited,
        'status' => ProtocolStatus::UnderReview,
    ]);

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.decisions.store', $protocol), [
            'decision_result' => 'qualified_for_exemption',
            'decision_date' => now()->toDateString(),
        ])->assertSessionHasErrors('decision_result');

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.decisions.store', $protocol), [
            'decision_result' => 'approved',
            'decision_date' => now()->toDateString(),
            'summary' => 'Approved after review.',
        ])->assertRedirect(route('rec.chair.protocols.show', $protocol));

    $protocol->refresh()->load('decisions.documents');

    expect($protocol->status)->toBe(ProtocolStatus::Approved)
        ->and($protocol->decisions)->toHaveCount(1)
        ->and($protocol->decisions->first()->documents->first()->document_type)->toBe(DecisionDocumentType::Form08CApprovalCertificate);

    Mail::assertSent(PublicDecisionIssuedMail::class);
});

test('approved decisions close the submission and refresh current approved documents', function () {
    Mail::fake();
    Storage::fake('rec');
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol([
        'review_route' => ReviewRoute::Expedited,
        'status' => ProtocolStatus::UnderReview,
    ]);
    $protocol->load('currentSubmission', 'currentProtocolVersion');
    $storage = app(RecStorageService::class);
    $sourcePath = $storage->submissionDirectory($protocol, $protocol->currentSubmission).'/submitted_files/source-protocol.pdf';

    Storage::disk('rec')->put($sourcePath, 'protocol-v1');

    $protocol->files()->create([
        'protocol_submission_id' => $protocol->currentSubmission->id,
        'protocol_version_id' => $protocol->currentProtocolVersion->id,
        'disk' => RecStorageService::DISK,
        'path' => $sourcePath,
        'original_name' => 'source-protocol.pdf',
        'mime_type' => 'application/pdf',
        'size' => 11,
        'category' => ProtocolFileCategory::ProtocolDocument,
        'folder_type' => ProtocolFileFolder::SubmittedFiles,
        'slot_key' => 'researchProposal',
        'document_type' => 'researchProposal',
        'version_label' => 'V1',
    ]);

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.decisions.store', $protocol), [
            'decision_result' => 'approved',
            'decision_date' => now()->toDateString(),
            'summary' => 'Approved after review.',
        ])->assertRedirect(route('rec.chair.protocols.show', $protocol));

    $protocol->refresh()->load(['currentSubmission', 'currentProtocolVersion', 'currentApprovedProtocolVersion', 'files']);
    $approvedCopy = $protocol->files->firstWhere('folder_type', ProtocolFileFolder::CurrentApprovedDocuments);

    expect($protocol->currentSubmission->status->value)->toBe('closed')
        ->and($protocol->currentSubmission->closed_at)->not->toBeNull()
        ->and($protocol->currentProtocolVersion->status)->toBe(ProtocolVersionStatus::Approved)
        ->and($protocol->currentApprovedProtocolVersion->id)->toBe($protocol->currentProtocolVersion->id)
        ->and($approvedCopy)->not->toBeNull()
        ->and($approvedCopy->path)->toStartWith($storage->caseDirectory($protocol).'/case_files/current_approved_documents/')
        ->and($approvedCopy->path)->toEndWith('_SUB001_STUDY_PROTOCOL_V1.pdf');

    Storage::disk('rec')->assertExists($sourcePath);
    Storage::disk('rec')->assertExists($approvedCopy->path);
});

function roleUser(AppRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * @param  array<string, mixed>  $protocolOverrides
 * @param  array<string, mixed>  $payloadOverrides
 */
function staffVerifiedProtocol(array $protocolOverrides = [], array $payloadOverrides = []): Protocol
{
    $submitter = RecSubmitter::factory()->verified()->create();
    $protocol = Protocol::factory()
        ->submitted()
        ->for($submitter, 'submitter')
        ->create($protocolOverrides);
    $submission = ProtocolSubmission::factory()
        ->for($protocol)
        ->for($submitter, 'submitter')
        ->create([
            'submitted_by_rec_submitter_id' => $submitter->id,
            'payload' => array_replace([
                'title' => $protocol->title,
                'piEmailAddress' => $submitter->email,
                'riskLevel' => 'minimal',
                'studyType' => 'human',
            ], $payloadOverrides),
        ]);

    $version = $protocol->protocolVersions()->create([
        'protocol_submission_id' => $submission->id,
        'version_number' => 1,
        'status' => ProtocolVersionStatus::Pending,
        'metadata' => [],
    ]);

    $submission->forceFill([
        'protocol_version_id' => $version->id,
        'protocol_version_number' => 1,
    ])->save();

    $protocol->forceFill([
        'current_submission_id' => $submission->id,
        'current_protocol_version_id' => $version->id,
    ])->save();

    return $protocol->refresh();
}
