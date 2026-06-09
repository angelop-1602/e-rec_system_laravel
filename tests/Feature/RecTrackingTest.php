<?php

use App\Models\Protocol;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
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

    $this->post(route('rec.tracking.authenticate'), [
        'tracking_code' => $submitter->tracking_code,
        'pin' => '123456',
    ]);

    $this->post(route('rec.tracking.corrections.store', [
        'trackingCode' => $submitter->tracking_code,
        'protocol' => $protocol,
    ]), [
        'pi_response_note' => 'Uploaded the missing consent document.',
        'documents' => [
            'correction' => UploadedFile::fake()->create('corrected-consent.pdf', 80, 'application/pdf'),
        ],
    ])->assertRedirect(route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code]));

    $protocol->refresh();

    expect($protocol->status)->toBe(ProtocolStatus::ScreeningCompleteness)
        ->and($protocol->submissions)->toHaveCount(2)
        ->and($protocol->protocolVersions)->toHaveCount(1)
        ->and($protocol->files)->toHaveCount(1);

    $storage = app(RecStorageService::class);
    $latestSubmission = $protocol->submissions()->latest('submission_number')->firstOrFail();

    expect($protocol->files->first()->disk)->toBe('rec')
        ->and($latestSubmission->protocol_version_number)->toBe(1)
        ->and($protocol->files->first()->path)->toStartWith($storage->submissionDirectory($protocol, $latestSubmission).'/submitted_files/')
        ->and($protocol->files->first()->path)->toContain('SUB_002_RESUBMISSION_');

    Storage::disk('rec')->assertExists($protocol->files->first()->path);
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
                'riskLevel' => 'minimal',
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
