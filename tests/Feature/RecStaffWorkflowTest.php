<?php

use App\AppRole;
use App\DecisionDocumentType;
use App\Mail\PublicCorrectionRequestedMail;
use App\Mail\PublicDecisionIssuedMail;
use App\Models\Decision;
use App\Models\Protocol;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolStatus;
use App\ProtocolVersionStatus;
use App\ReviewAssignmentStatus;
use App\ReviewRoute;
use App\Services\Rec\DocumentGenerators\Form07aApplicationFormGenerator;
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

test('chair can monitor the REC workspace overview', function () {
    $chair = roleUser(AppRole::Chair);
    $verified = staffVerifiedProtocol();
    $underReview = staffVerifiedProtocol([
        'status' => ProtocolStatus::UnderReview,
        'review_route' => ReviewRoute::Expedited,
    ]);
    $reviewer = roleUser(AppRole::Reviewer);

    ReviewAssignment::factory()->create([
        'protocol_id' => $underReview->id,
        'reviewer_id' => $reviewer->id,
        'assigned_by' => $chair->id,
        'status' => ReviewAssignmentStatus::Assigned,
        'due_at' => now()->subDay(),
    ]);

    $this->actingAs($chair)
        ->get(route('rec.chair.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/dashboard')
            ->has('overview', 4)
            ->has('workflowBuckets')
            ->has('routeBuckets')
            ->has('reviewWorkload')
            ->has('actionItems', 4)
            ->has('recentProtocols', 2));
});

test('chair can monitor reviewer assignments decisions and archives', function () {
    $chair = roleUser(AppRole::Chair);
    $reviewer = roleUser(AppRole::Reviewer);
    $reviewProtocol = staffVerifiedProtocol([
        'status' => ProtocolStatus::UnderReview,
        'review_route' => ReviewRoute::Expedited,
    ]);
    $decisionProtocol = staffVerifiedProtocol([
        'status' => ProtocolStatus::Approved,
        'review_route' => ReviewRoute::Expedited,
    ]);
    $archivedProtocol = staffVerifiedProtocol([
        'status' => ProtocolStatus::Archived,
        'archived_at' => now(),
        'review_route' => ReviewRoute::Expedited,
    ]);

    ReviewAssignment::factory()->create([
        'protocol_id' => $reviewProtocol->id,
        'reviewer_id' => $reviewer->id,
        'assigned_by' => $chair->id,
    ]);

    Decision::factory()->create([
        'protocol_id' => $decisionProtocol->id,
        'protocol_submission_id' => $decisionProtocol->current_submission_id,
        'decided_by' => $chair->id,
    ]);

    $this->actingAs($chair)
        ->get(route('rec.chair.reviews.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/reviews')
            ->has('summary')
            ->has('assignments', 1)
            ->where('assignments.0.protocolId', $reviewProtocol->id));

    $this->actingAs($chair)
        ->get(route('rec.chair.decisions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/decisions')
            ->has('summary')
            ->has('pendingProtocols', 1)
            ->has('decisions', 1)
            ->where('decisions.0.protocolId', $decisionProtocol->id));

    $this->actingAs($chair)
        ->get(route('rec.chair.archive.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/archive')
            ->has('protocols', 1)
            ->where('protocols.0.id', $archivedProtocol->id));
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

test('chair protocol view exposes initial document check items', function () {
    Storage::fake('rec');
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();
    $protocol->load('currentSubmission', 'currentProtocolVersion');

    $file = $protocol->files()->create([
        'protocol_submission_id' => $protocol->currentSubmission->id,
        'protocol_version_id' => $protocol->currentProtocolVersion->id,
        'disk' => RecStorageService::DISK,
        'path' => 'rec_storage/testing/submitted_files/StudyProtocol_V1.pdf',
        'original_name' => 'StudyProtocol_V1.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1234,
        'category' => ProtocolFileCategory::ProtocolDocument,
        'folder_type' => ProtocolFileFolder::SubmittedFiles,
        'slot_key' => 'researchProposal',
        'document_type' => 'researchProposal',
        'version_label' => 'V1',
    ]);

    $response = $this->actingAs($chair)
        ->get(route('rec.chair.protocols.show', $protocol))
        ->assertOk();

    $form07a = $protocol->refresh()->files()
        ->where('slot_key', Form07aApplicationFormGenerator::SLOT_KEY)
        ->firstOrFail();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('rec/chair/show')
        ->where('protocol.initialDocumentCheck.canUpdate', true)
        ->where('protocol.initialDocumentCheck.downloadAllUrl', route('rec.chair.protocols.files.download-all', $protocol))
        ->where('protocol.initialDocumentCheck.title', 'Initial Submission Check')
        ->where('protocol.initialDocumentCheck.items.0.itemKey', 'protocolReviewApplicationForm')
        ->where('protocol.initialDocumentCheck.items.0.fileName', Form07aApplicationFormGenerator::ORIGINAL_NAME)
        ->where('protocol.initialDocumentCheck.items.0.fileUrl', route('rec.chair.protocols.files.show', ['protocol' => $protocol, 'file' => $form07a]))
        ->where('protocol.initialDocumentCheck.items.0.status', 'pending')
        ->where('protocol.initialDocumentCheck.items.1.itemKey', 'endorsementLetter')
        ->where('protocol.initialDocumentCheck.items.1.status', 'missing')
        ->where('protocol.initialDocumentCheck.items.2.itemKey', 'researchProposal')
        ->where('protocol.initialDocumentCheck.items.2.fileName', 'StudyProtocol_V1.pdf')
        ->where('protocol.initialDocumentCheck.items.2.fileUrl', route('rec.chair.protocols.files.show', ['protocol' => $protocol, 'file' => $file]))
        ->where('protocol.initialDocumentCheck.items.2.status', 'pending'));

    expect(data_get($protocol->currentSubmission->fresh()->payload, 'documentChecklist.slots.protocolReviewApplicationForm.fileId'))->toBe((string) $form07a->id);
    Storage::disk('rec')->assertExists($form07a->path);
});

test('chair can securely preview protocol files', function () {
    Storage::fake('rec');
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();
    $protocol->load('currentSubmission', 'currentProtocolVersion');
    $path = 'rec_storage/testing/submitted_files/StudyProtocol_V1.pdf';

    Storage::disk('rec')->put($path, 'protocol-v1');

    $file = $protocol->files()->create([
        'protocol_submission_id' => $protocol->currentSubmission->id,
        'protocol_version_id' => $protocol->currentProtocolVersion->id,
        'disk' => RecStorageService::DISK,
        'path' => $path,
        'original_name' => 'StudyProtocol_V1.pdf',
        'mime_type' => 'application/pdf',
        'size' => 11,
        'category' => ProtocolFileCategory::ProtocolDocument,
        'folder_type' => ProtocolFileFolder::SubmittedFiles,
        'slot_key' => 'researchProposal',
        'document_type' => 'researchProposal',
        'version_label' => 'V1',
    ]);
    $otherProtocol = staffVerifiedProtocol();

    $response = $this->actingAs($chair)
        ->get(route('rec.chair.protocols.files.show', ['protocol' => $protocol, 'file' => $file]))
        ->assertOk()
        ->assertHeader('x-content-type-options', 'nosniff');

    expect($response->headers->get('content-disposition'))->toContain('inline');

    $this->actingAs($chair)
        ->get(route('rec.chair.protocols.files.show', ['protocol' => $otherProtocol, 'file' => $file]))
        ->assertNotFound();
});

test('chair can download all current initial submission files as a zip', function () {
    Storage::fake('rec');
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();
    $protocol->load('currentSubmission', 'currentProtocolVersion');
    $protocolPath = 'rec_storage/testing/submitted_files/StudyProtocol_V1.pdf';
    $paymentPath = 'rec_storage/testing/case_files/payment/PaymentSlip.pdf';

    Storage::disk('rec')->put($protocolPath, 'protocol-v1');
    Storage::disk('rec')->put($paymentPath, 'payment-slip');

    $protocol->files()->create([
        'protocol_submission_id' => $protocol->currentSubmission->id,
        'protocol_version_id' => $protocol->currentProtocolVersion->id,
        'disk' => RecStorageService::DISK,
        'path' => $protocolPath,
        'original_name' => 'StudyProtocol_V1.pdf',
        'mime_type' => 'application/pdf',
        'size' => 11,
        'category' => ProtocolFileCategory::ProtocolDocument,
        'folder_type' => ProtocolFileFolder::SubmittedFiles,
        'slot_key' => 'researchProposal',
        'document_type' => 'researchProposal',
        'version_label' => 'V1',
    ]);
    $protocol->files()->create([
        'protocol_submission_id' => null,
        'protocol_version_id' => null,
        'disk' => RecStorageService::DISK,
        'path' => $paymentPath,
        'original_name' => 'PaymentSlip.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12,
        'category' => ProtocolFileCategory::Other,
        'folder_type' => ProtocolFileFolder::CasePayment,
        'slot_key' => 'proofOfPayment',
        'document_type' => 'proofOfPayment',
        'version_label' => null,
    ]);

    $response = $this->actingAs($chair)
        ->get(route('rec.chair.protocols.files.download-all', $protocol))
        ->assertOk()
        ->assertDownload($protocol->protocol_code.'_initial_submission_files.zip')
        ->assertHeader('x-content-type-options', 'nosniff');

    $zip = new ZipArchive;
    $zipPath = $response->baseResponse->getFile()->getPathname();

    expect($zip->open($zipPath))->toBeTrue()
        ->and($zip->locateName('Form_07A_Protocol_Review_Application_Form.docx'))->not->toBeFalse()
        ->and($zip->locateName('StudyProtocol_V1.pdf'))->not->toBeFalse()
        ->and($zip->locateName('PaymentSlip.pdf'))->not->toBeFalse();

    $zip->close();
});

test('chair initial document check requires notes for returned and missing documents', function () {
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.screening.store', $protocol), [
            'action' => 'return_for_changes',
            'items' => [
                [
                    'item_type' => 'document',
                    'item_key' => 'researchProposal',
                    'section_key' => 'basic_requirements',
                    'label_snapshot' => 'Research Proposal / Study Protocol',
                    'status' => 'returned',
                ],
            ],
        ])->assertSessionHasErrors('items.0.chair_note');

    expect($protocol->refresh()->status)->toBe(ProtocolStatus::Submitted);
});

test('chair cannot accept initial check while submitted documents are pending review', function () {
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();
    $protocol->load('currentSubmission', 'currentProtocolVersion');

    $file = $protocol->files()->create([
        'protocol_submission_id' => $protocol->currentSubmission->id,
        'protocol_version_id' => $protocol->currentProtocolVersion->id,
        'disk' => RecStorageService::DISK,
        'path' => 'rec_storage/testing/submitted_files/StudyProtocol_V1.pdf',
        'original_name' => 'StudyProtocol_V1.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1234,
        'category' => ProtocolFileCategory::ProtocolDocument,
        'folder_type' => ProtocolFileFolder::SubmittedFiles,
        'slot_key' => 'researchProposal',
        'document_type' => 'researchProposal',
        'version_label' => 'V1',
    ]);

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.screening.store', $protocol), [
            'action' => 'accept',
            'items' => [
                [
                    'item_type' => 'document',
                    'item_key' => 'researchProposal',
                    'section_key' => 'basic_requirements',
                    'label_snapshot' => 'Research Proposal / Study Protocol',
                    'file_id' => $file->id,
                    'status' => 'pending',
                ],
            ],
        ])->assertSessionHasErrors('action');

    expect($protocol->refresh()->status)->toBe(ProtocolStatus::Submitted);
});

test('chair stores initial document check items', function () {
    Mail::fake();
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.screening.store', $protocol), [
            'action' => 'return_for_changes',
            'summary_note' => 'The uploaded protocol needs revision.',
            'items' => [
                [
                    'item_type' => 'document',
                    'item_key' => 'researchProposal',
                    'section_key' => 'basic_requirements',
                    'label_snapshot' => 'Research Proposal / Study Protocol',
                    'status' => 'returned',
                    'chair_note' => 'Upload the signed protocol file.',
                ],
            ],
        ])->assertRedirect(route('rec.chair.protocols.show', $protocol));

    $protocol->refresh()->load('currentSubmission.screeningSession.items');
    $screeningSession = $protocol->currentSubmission->screeningSession;
    $screeningItem = $screeningSession->items->first();

    expect($protocol->status)->toBe(ProtocolStatus::AwaitingMissingRequirements)
        ->and($screeningSession->summary_note)->toBe('The uploaded protocol needs revision.')
        ->and($screeningSession->items)->toHaveCount(1)
        ->and($screeningItem->item_key)->toBe('researchProposal')
        ->and($screeningItem->status->value)->toBe('returned')
        ->and($screeningItem->chair_note)->toBe('Upload the signed protocol file.');

    Mail::assertSent(PublicCorrectionRequestedMail::class);
});

test('chair stores requested custom documents in initial completeness check', function () {
    Mail::fake();
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.screening.store', $protocol), [
            'action' => 'return_for_changes',
            'summary_note' => 'Submit the added site authorization.',
            'items' => [
                [
                    'item_type' => 'custom_document',
                    'item_key' => 'chair-requested-custom-document-test',
                    'section_key' => 'supplementary_documents',
                    'label_snapshot' => 'Signed site authorization',
                    'status' => 'missing',
                    'chair_note' => 'Upload the signed site authorization.',
                ],
            ],
        ])->assertRedirect(route('rec.chair.protocols.show', $protocol));

    $this->actingAs($chair)
        ->get(route('rec.chair.protocols.show', $protocol))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/show')
            ->where('protocol.initialDocumentCheck.items.14.itemKey', 'chair-requested-custom-document-test')
            ->where('protocol.initialDocumentCheck.items.14.label', 'Signed site authorization')
            ->where('protocol.initialDocumentCheck.items.14.isChairRequested', true)
            ->where('protocol.initialDocumentCheck.items.14.status', 'missing'));
});

test('chair clears completeness before routing and reviewer assignment', function () {
    $chair = roleUser(AppRole::Chair);
    $protocol = staffVerifiedProtocol();

    $this->actingAs($chair)
        ->post(route('rec.chair.protocols.screening.store', $protocol), [
            'action' => 'accept',
        ])->assertRedirect(route('rec.chair.protocols.show', $protocol));

    expect($protocol->refresh()->review_route)->toBeNull()
        ->and($protocol->status)->toBe(ProtocolStatus::ScreeningExemption);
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

test('chair users cannot access reviewer workspace routes', function () {
    $chair = roleUser(AppRole::Chair);

    $this->actingAs($chair)
        ->get(route('rec.reviewer.assignments.index'))
        ->assertForbidden();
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
                'riskLevel' => null,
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
