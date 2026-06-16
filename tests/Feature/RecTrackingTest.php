<?php

use App\CompletenessScreeningItemStatus;
use App\CompletenessScreeningItemType;
use App\Models\Protocol;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolFileStatus;
use App\ProtocolStatus;
use App\ProtocolVersionStatus;
use App\Services\Rec\RecStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('correct tracking code and pin can view status', function () {
    [$submitter, $protocol] = verifiedTrackedProtocol();

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '123456',
    ])->assertRedirect(route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code]));

    $this->get(route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/tracking/show')
            ->where('trackingCode', $submitter->tracking_code));
});

test('wrong tracking pin is rejected and rate limited', function () {
    [$submitter] = verifiedTrackedProtocol();

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '000000',
    ])->assertSessionHasErrors('pin');

    for ($attempt = 0; $attempt < 9; $attempt++) {
        $this->post(route('rec.tracking.authenticate'), [
            'tracking_code' => $submitter->tracking_code,
            'pin' => '000000',
        ]);
    }

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '000000',
    ])->assertStatus(429);
});

test('corrections can be submitted only when requested', function () {
    Storage::fake('rec');
    [$submitter, $protocol] = verifiedTrackedProtocol([
        'status' => ProtocolStatus::AwaitingMissingRequirements,
    ]);
    $protocol->load('currentSubmission', 'currentProtocolVersion');
    $storage = app(RecStorageService::class);
    $oldPath = $storage->submissionDirectory($protocol, $protocol->currentSubmission).'/submitted_files/old-protocol.pdf';

    Storage::disk('rec')->put($oldPath, 'old-protocol');

    $oldFile = $protocol->files()->create([
        'protocol_submission_id' => $protocol->currentSubmission->id,
        'protocol_version_id' => $protocol->currentProtocolVersion->id,
        'disk' => RecStorageService::DISK,
        'path' => $oldPath,
        'original_name' => 'old-protocol.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12,
        'category' => ProtocolFileCategory::ProtocolDocument,
        'folder_type' => ProtocolFileFolder::SubmittedFiles,
        'slot_key' => 'researchProposal',
        'document_type' => 'researchProposal',
        'version_label' => 'V1',
    ]);
    $screeningSession = $protocol->currentSubmission->screeningSession()->create([
        'protocol_id' => $protocol->id,
        'summary_note' => 'Revise the study protocol.',
    ]);

    $screeningSession->items()->create([
        'protocol_id' => $protocol->id,
        'protocol_submission_id' => $protocol->currentSubmission->id,
        'item_type' => CompletenessScreeningItemType::Document,
        'item_key' => 'researchProposal',
        'section_key' => 'basic_requirements',
        'label_snapshot' => 'Research Proposal / Study Protocol',
        'sort_order' => 1,
        'status' => CompletenessScreeningItemStatus::Returned,
        'chair_note' => 'Upload the corrected protocol.',
        'value_snapshot' => [
            'file_id' => $oldFile->id,
        ],
    ]);

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '123456',
    ]);

    $this->get(route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('protocols.0.correctionRequests.0.label', 'Research Proposal / Study Protocol')
            ->where('protocols.0.correctionRequests.0.uploadKey', 'file:'.$oldFile->id)
            ->where('protocols.0.correctionRequests.0.fileName', 'old-protocol.pdf'));

    $this->post(route('rec.tracking.corrections.store', [
        'trackingCode' => $submitter->tracking_code,
        'protocol' => $protocol,
    ]), [
        'pi_response_note' => 'Uploaded the missing consent document.',
        'documents' => [
            'file:'.$oldFile->id => UploadedFile::fake()->create('corrected-protocol.pdf', 80, 'application/pdf'),
        ],
    ])->assertRedirect(route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code]));

    $protocol->refresh()->load(['currentSubmission', 'submissions', 'protocolVersions', 'files', 'workflowEvents']);
    $revisedProtocolFile = $protocol->files->firstWhere('slot_key', 'researchProposal');
    $correctionEvent = $protocol->workflowEvents->firstWhere('event_type', 'public_initial_correction_submitted');

    expect($protocol->status)->toBe(ProtocolStatus::ScreeningCompleteness)
        ->and($protocol->submissions)->toHaveCount(1)
        ->and($protocol->protocolVersions)->toHaveCount(1)
        ->and($protocol->files)->toHaveCount(1)
        ->and($revisedProtocolFile->disk)->toBe('rec')
        ->and($revisedProtocolFile->status)->toBe(ProtocolFileStatus::Revised)
        ->and($revisedProtocolFile->version_label)->toBe('V1')
        ->and($revisedProtocolFile->original_name)->toBe('corrected-protocol.pdf')
        ->and($revisedProtocolFile->path)->toStartWith($storage->submissionDirectory($protocol, $protocol->currentSubmission).'/submitted_files/')
        ->and($revisedProtocolFile->path)->toContain('SUB001')
        ->and($revisedProtocolFile->path)->toContain('V1')
        ->and($correctionEvent)->not->toBeNull()
        ->and(data_get($correctionEvent->metadata, 'replaced_files.0.original_name'))->toBe('old-protocol.pdf')
        ->and(data_get($correctionEvent->metadata, 'replaced_files.0.new_original_name'))->toBe('corrected-protocol.pdf')
        ->and(data_get($correctionEvent->metadata, 'replaced_files.0.requested_document_key'))->toBe('file:'.$oldFile->id);

    Storage::disk('rec')->assertMissing($oldPath);
    Storage::disk('rec')->assertExists($revisedProtocolFile->path);
});

test('revision-required resubmissions increment the protocol version', function () {
    Storage::fake('rec');
    [$submitter, $protocol] = verifiedTrackedProtocol([
        'status' => ProtocolStatus::RevisionsRequiredMinor,
    ]);

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '123456',
    ]);

    $this->post(route('rec.tracking.corrections.store', [
        'trackingCode' => $submitter->tracking_code,
        'protocol' => $protocol,
    ]), [
        'pi_response_note' => 'Uploaded revised protocol V2.',
        'documents' => [
            'researchProposal' => UploadedFile::fake()->create('revised-protocol.pdf', 90, 'application/pdf'),
        ],
    ])->assertRedirect(route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code]));

    $protocol->refresh()->load(['protocolVersions', 'submissions', 'files']);
    $latestSubmission = $protocol->submissions()->latest('submission_number')->firstOrFail();
    $latestVersion = $protocol->protocolVersions()->latest('version_number')->firstOrFail();
    $revisedProtocolFile = $protocol->files->firstWhere('slot_key', 'researchProposal');

    expect($protocol->status)->toBe(ProtocolStatus::Resubmitted)
        ->and($protocol->protocolVersions)->toHaveCount(2)
        ->and($latestVersion->version_number)->toBe(2)
        ->and($latestVersion->previous_protocol_version_id)->not->toBeNull()
        ->and($latestSubmission->protocol_version_number)->toBe(2)
        ->and($revisedProtocolFile->version_label)->toBe('V2')
        ->and($revisedProtocolFile->path)->toEndWith('_SUB002_STUDY_PROTOCOL_V2.pdf');

    Storage::disk('rec')->assertExists($revisedProtocolFile->path);
});

test('tracking corrections reject word protocol documents', function () {
    Storage::fake('rec');
    [$submitter, $protocol] = verifiedTrackedProtocol([
        'status' => ProtocolStatus::RevisionsRequiredMinor,
    ]);

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '123456',
    ]);

    $this->post(route('rec.tracking.corrections.store', [
        'trackingCode' => $submitter->tracking_code,
        'protocol' => $protocol,
    ]), [
        'pi_response_note' => 'Uploaded revised protocol V2.',
        'documents' => [
            'researchProposal' => UploadedFile::fake()->create('revised-protocol.docx', 90, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ],
    ])->assertSessionHasErrors(['documents.researchProposal']);
});

test('final records cannot be edited through tracking', function () {
    [$submitter, $protocol] = verifiedTrackedProtocol([
        'status' => ProtocolStatus::Approved,
    ]);

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '123456',
    ]);

    $this->post(route('rec.tracking.corrections.store', [
        'trackingCode' => $submitter->tracking_code,
        'protocol' => $protocol,
    ]), [
        'pi_response_note' => 'Trying to edit after approval.',
    ])->assertForbidden();
});

/**
 * @param  array<string, mixed>  $protocolOverrides
 * @return array{0: RecSubmitter, 1: Protocol}
 */
function verifiedTrackedProtocol(array $protocolOverrides = []): array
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
            'payload' => [
                'title' => $protocol->title,
                'piEmailAddress' => $submitter->email,
                'riskLevel' => null,
                'studyType' => 'human',
            ],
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

    return [$submitter, $protocol->refresh()];
}
