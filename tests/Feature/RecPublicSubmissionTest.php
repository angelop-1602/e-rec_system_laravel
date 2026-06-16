<?php

use App\AppRole;
use App\Mail\PublicSubmissionTrackingMail;
use App\Mail\PublicSubmissionVerificationMail;
use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\User;
use App\ProtocolFileCategory;
use App\ProtocolReviewCycleStatus;
use App\ProtocolStatus;
use App\Services\Rec\DocumentGenerators\Form07aApplicationFormGenerator;
use App\Services\Rec\RecStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('valid public submission creates a hidden pending protocol', function () {
    Mail::fake();
    Storage::fake('rec');

    $this->post(route('rec.submissions.store'), validPublicRecPayload([
        'documents' => [
            'researchProposal' => UploadedFile::fake()->create('protocol.pdf', 120, 'application/pdf'),
            'proofOfPayment' => UploadedFile::fake()->create('receipt.pdf', 50, 'application/pdf'),
        ],
        'additional_informed_consent_forms' => [
            ['client_id' => 'adult-icf', 'participant_label' => 'Adult participants'],
        ],
        'additional_informed_consent_documents' => [
            'adult-icf' => UploadedFile::fake()->create('adult-icf.pdf', 80, 'application/pdf'),
        ],
        'custom_supporting_documents' => [
            ['client_id' => 'community-clearance', 'label' => 'Community clearance'],
        ],
        'custom_supporting_document_files' => [
            'community-clearance' => UploadedFile::fake()->create('clearance.pdf', 80, 'application/pdf'),
        ],
    ]))->assertRedirect();

    $protocol = Protocol::with(['submitter', 'currentSubmission', 'currentReviewCycle', 'currentProtocolVersion', 'files'])->firstOrFail();
    $payload = $protocol->currentSubmission->payload;
    $storage = app(RecStorageService::class);
    $caseDirectory = $storage->caseDirectory($protocol);
    $submissionDirectory = $storage->submissionDirectory($protocol, $protocol->currentSubmission);
    $form07a = $protocol->files->firstWhere('slot_key', 'protocolReviewApplicationForm');
    $researchProposal = $protocol->files->firstWhere('slot_key', 'researchProposal');
    $paymentProof = $protocol->files->firstWhere('slot_key', 'proofOfPayment');

    expect($protocol->status)->toBe(ProtocolStatus::PendingEmailVerification)
        ->and($protocol->email_verified_at)->toBeNull()
        ->and($protocol->protocol_code)->toBe('SPUP_'.now()->format('Y').'_'.str_pad((string) $protocol->id, 4, '0', STR_PAD_LEFT).'_SR_NC')
        ->and($protocol->short_title)->toBeNull()
        ->and($protocol->currentProtocolVersion->version_number)->toBe(1)
        ->and($protocol->currentReviewCycle)->not->toBeNull()
        ->and($protocol->currentReviewCycle->protocol_submission_id)->toBe($protocol->currentSubmission->id)
        ->and($protocol->currentReviewCycle->status)->toBe(ProtocolReviewCycleStatus::PendingEmailVerification)
        ->and($protocol->currentSubmission->protocol_version_number)->toBe(1)
        ->and($payload['piEmailAddress'])->toBe('pi@example.com')
        ->and(array_key_exists('shortTitle', $payload))->toBeFalse()
        ->and($payload['protocolVersionNumber'])->toBe(1)
        ->and($payload['riskLevel'])->toBeNull()
        ->and($payload['coResearchers'])->toHaveCount(1)
        ->and($payload['coResearchers'][0]['name'])->toBe('Co Investigator')
        ->and(array_key_exists('positionInstitution', $payload['coResearchers'][0]))->toBeFalse()
        ->and($payload['otherRecName'])->toBe('')
        ->and(data_get($payload, 'documentChecklist.slots.protocolReviewApplicationForm.originalName'))->toBe('Form 07A Protocol Review Application Form.docx')
        ->and(data_get($payload, 'documentChecklist.slots.endorsementLetter.originalName'))->toBe('endorsement.pdf')
        ->and(data_get($payload, 'documentChecklist.slots.researchProposal.originalName'))->toBe('protocol.pdf')
        ->and(data_get($payload, 'documentChecklist.additionalInformedConsentForms.0.participantLabel'))->toBe('Adult participants')
        ->and(data_get($payload, 'documentChecklist.additionalInformedConsentForms.0.document.originalName'))->toBe('adult-icf.pdf')
        ->and(data_get($payload, 'documentChecklist.customSupportingDocuments.0.document.originalName'))->toBe('clearance.pdf')
        ->and($protocol->files)->toHaveCount(7)
        ->and($form07a)->not->toBeNull()
        ->and($form07a->category)->toBe(ProtocolFileCategory::SubmissionForm)
        ->and($form07a->protocol_review_cycle_id)->toBe($protocol->currentReviewCycle->id)
        ->and($form07a->version_label)->toBe('V1')
        ->and($form07a->path)->toEndWith('_SUB001_FORM_07A_PROTOCOL_REVIEW_APPLICATION_V1.docx')
        ->and($form07a->path)->toStartWith($submissionDirectory.'/submitted_files/')
        ->and($researchProposal)->not->toBeNull()
        ->and($researchProposal->disk)->toBe('rec')
        ->and($researchProposal->protocol_review_cycle_id)->toBe($protocol->currentReviewCycle->id)
        ->and($researchProposal->version_label)->toBe('V1')
        ->and($researchProposal->path)->toEndWith('_SUB001_STUDY_PROTOCOL_V1.pdf')
        ->and($researchProposal->path)->toStartWith($submissionDirectory.'/submitted_files/')
        ->and($paymentProof)->not->toBeNull()
        ->and($paymentProof->protocol_submission_id)->toBeNull()
        ->and($paymentProof->protocol_review_cycle_id)->toBeNull()
        ->and($paymentProof->folder_type->value)->toBe('case_payment')
        ->and($paymentProof->path)->toEndWith('_CASE_PAYMENT.pdf')
        ->and($paymentProof->path)->toStartWith($caseDirectory.'/case_files/payment/')
        ->and(Storage::disk('rec')->directoryExists($caseDirectory.'/case_files/registration'))->toBeTrue()
        ->and(Storage::disk('rec')->directoryExists($caseDirectory.'/case_files/payment'))->toBeTrue()
        ->and(Storage::disk('rec')->directoryExists($caseDirectory.'/case_files/current_approved_documents'))->toBeTrue()
        ->and(Storage::disk('rec')->directoryExists($caseDirectory.'/archive'))->toBeTrue()
        ->and(Storage::disk('rec')->directoryExists($submissionDirectory.'/review_files'))->toBeTrue()
        ->and(Storage::disk('rec')->directoryExists($submissionDirectory.'/decision_files'))->toBeTrue()
        ->and(Storage::disk('rec')->directoryExists($submissionDirectory.'/released_files'))->toBeTrue()
        ->and(Storage::disk('rec')->directoryExists($submissionDirectory.'/closed_snapshot'))->toBeTrue();

    $form07aText = recDocxText($form07a->path);

    expect($form07aText)->toContain('Community health protocol')
        ->toContain('Principal Investigator')
        ->toContain('Faculty Researcher, SPUP')
        ->toContain('Co Investigator')
        ->toContain('Research Adviser')
        ->toContain('Adult student participants.')
        ->not->toContain('<<PROTOCOL_TITLE>>')
        ->not->toContain('<<PI_NAME>>');

    Storage::disk('rec')->assertExists($form07a->path);
    Storage::disk('rec')->assertExists($researchProposal->path);
    Storage::disk('rec')->assertExists($paymentProof->path);
    Mail::assertSent(PublicSubmissionVerificationMail::class);
});

test('generated form 07a is saved once and recreated only when the private file is missing', function () {
    Mail::fake();
    Storage::fake('rec');

    $this->post(route('rec.submissions.store'), validPublicRecPayload())->assertRedirect();

    $protocol = Protocol::with('currentSubmission')->firstOrFail();
    $submission = $protocol->currentSubmission;
    $payload = $submission->payload;
    $generator = app(Form07aApplicationFormGenerator::class);
    $form07a = $protocol->files()
        ->where('slot_key', Form07aApplicationFormGenerator::SLOT_KEY)
        ->firstOrFail();

    $reusedFile = $generator->generate($protocol, $submission, $payload);

    expect($reusedFile->id)->toBe($form07a->id)
        ->and($reusedFile->path)->toBe($form07a->path)
        ->and(ProtocolFile::query()
            ->where('protocol_id', $protocol->id)
            ->where('slot_key', Form07aApplicationFormGenerator::SLOT_KEY)
            ->count())->toBe(1);

    Storage::disk('rec')->delete($form07a->path);
    Storage::disk('rec')->assertMissing($form07a->path);

    $restoredFile = $generator->generate($protocol->fresh(), $submission->fresh(), $payload);

    expect($restoredFile->id)->toBe($form07a->id)
        ->and($restoredFile->path)->toBe($form07a->path)
        ->and(ProtocolFile::query()
            ->where('protocol_id', $protocol->id)
            ->where('slot_key', Form07aApplicationFormGenerator::SLOT_KEY)
            ->count())->toBe(1);

    Storage::disk('rec')->assertExists($restoredFile->path);
});

test('invalid public submission is rejected', function () {
    Storage::fake('rec');

    $this->post(route('rec.submissions.store'), validPublicRecPayload([
        'title' => '',
        'documents' => [
            'researchProposal' => UploadedFile::fake()->create('script.exe', 4, 'application/octet-stream'),
        ],
    ]))->assertSessionHasErrors(['title', 'documents.researchProposal']);
});

test('word protocol documents are rejected because uploads must be previewable', function () {
    Storage::fake('rec');

    $this->post(route('rec.submissions.store'), validPublicRecPayload([
        'documents' => [
            'researchProposal' => UploadedFile::fake()->create('protocol.docx', 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ],
    ]))->assertSessionHasErrors(['documents.researchProposal']);
});

test('non-human submissions require a no-participant explanation', function () {
    Storage::fake('rec');

    $this->post(route('rec.submissions.store'), validPublicRecPayload([
        'does_not_involve_human_participants' => '1',
        'informed_consent_form_participants' => '',
        'non_human_study_kind' => 'non_human',
        'participant_count' => null,
        'participant_description' => '',
        'study_type' => 'non_human',
        'uses_informed_consent' => '0',
    ]))->assertSessionHasErrors(['participant_description']);
});

test('non-human public submission follows the protocol information flow', function () {
    Mail::fake();
    Storage::fake('rec');

    $this->post(route('rec.submissions.store'), validPublicRecPayload([
        'does_not_involve_human_participants' => '1',
        'informed_consent_form_participants' => '',
        'non_human_study_kind' => 'non_human',
        'participant_count' => null,
        'participant_description' => 'This protocol analyzes de-identified public policy documents and does not involve human participants.',
        'study_type' => 'non_human',
        'uses_informed_consent' => '0',
    ]))->assertRedirect();

    $protocol = Protocol::with(['currentSubmission', 'files'])->firstOrFail();
    $payload = $protocol->currentSubmission->payload;
    $form07a = $protocol->files->firstWhere('slot_key', Form07aApplicationFormGenerator::SLOT_KEY);

    expect($protocol->involves_human_participants)->toBeFalse()
        ->and($protocol->is_animal_study)->toBeFalse()
        ->and($payload['doesNotInvolveHumanParticipants'])->toBeTrue()
        ->and($payload['documentChecklist']['additionalInformedConsentForms'])->toBe([])
        ->and($payload['documentChecklist']['assentForms'])->toBe([])
        ->and($payload['documentChecklist']['informedConsentFormParticipants'])->toBe('')
        ->and($payload['documentChecklist']['parentGuardianConsentForms'])->toBe([])
        ->and($payload['nonHumanStudyKind'])->toBe('non_human')
        ->and($payload['participantCount'])->toBeNull()
        ->and($payload['participantDescription'])->toBe('This protocol analyzes de-identified public policy documents and does not involve human participants.')
        ->and($payload['riskLevel'])->toBeNull()
        ->and($payload['studyType'])->toBe('non_human')
        ->and($payload['usesInformedConsent'])->toBeFalse();

    $form07aText = recDocxText($form07a->path);

    expect($form07aText)->toContain('N/A')
        ->toContain('This protocol analyzes de-identified public policy documents and does not involve human participants.');

    Mail::assertSent(PublicSubmissionVerificationMail::class);
});

test('verification exposes the protocol to the chair queue and issues tracking credentials', function () {
    Mail::fake();

    $this->post(route('rec.submissions.store'), validPublicRecPayload())->assertRedirect();

    $protocol = Protocol::firstOrFail();
    $verificationUrl = URL::temporarySignedRoute('rec.submissions.verify', now()->addDay(), ['protocol' => $protocol->id]);

    $this->get($verificationUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/submissions/verified')
            ->where('protocol.id', $protocol->id)
            ->has('tracking.code')
            ->has('tracking.pin'));

    $protocol->refresh()->load('submitter', 'currentReviewCycle');

    expect($protocol->status)->toBe(ProtocolStatus::Submitted)
        ->and($protocol->email_verified_at)->not->toBeNull()
        ->and($protocol->currentReviewCycle->status)->toBe(ProtocolReviewCycleStatus::Submitted)
        ->and($protocol->submitter->tracking_code)->not->toBeNull()
        ->and($protocol->submitter->tracking_pin_hash)->not->toBeNull()
        ->and($protocol->submitter->tracking_pin_hash)->not->toBe('123456');

    Mail::assertSent(PublicSubmissionTrackingMail::class);

    Protocol::factory()->create();
    $chair = User::factory()->create();
    $chair->assignRole(AppRole::Chair);

    $this->actingAs($chair)
        ->get(route('rec.chair.protocols.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rec/chair/index')
            ->has('protocols', 1)
            ->where('protocols.0.id', $protocol->id));
});

test('expired verification links are rejected', function () {
    $protocol = Protocol::factory()->create();
    $verificationUrl = URL::temporarySignedRoute('rec.submissions.verify', now()->subMinute(), ['protocol' => $protocol->id]);

    $this->get($verificationUrl)->assertForbidden();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validPublicRecPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'title' => 'Community health protocol',
        'pi_name' => 'Principal Investigator',
        'pi_email' => 'pi@example.com',
        'pi_contact_number' => '09171234567',
        'pi_position' => 'Faculty Researcher',
        'pi_position_institution' => 'Faculty Researcher, SPUP',
        'pi_institution' => 'SPUP',
        'pi_department' => 'Nursing',
        'pi_address' => 'Tuguegarao City',
        'advisers' => [
            ['name' => 'Research Adviser'],
        ],
        'co_researchers' => [
            ['name' => 'Co Investigator'],
        ],
        'brief_description' => 'A minimal-risk human participant study.',
        'does_not_involve_human_participants' => '0',
        'uses_informed_consent' => '1',
        'study_type' => 'human',
        'non_human_study_kind' => '',
        'nature_of_study' => 'faculty_staff_research',
        'nature_of_study_other' => '',
        'type_of_study' => 'social_behavioral',
        'type_of_study_other' => '',
        'study_site' => 'within_university',
        'study_site_details' => 'SPUP campus',
        'funding_source' => 'self_funded',
        'funding_source_other' => '',
        'start_date' => now()->format('Y-m'),
        'end_date' => now()->addMonth()->format('Y-m'),
        'participant_count' => 25,
        'participant_description' => 'Adult student participants.',
        'has_technical_review' => 'yes',
        'has_other_rec_submission' => 'no',
        'another_rec_details' => '',
        'other_rec_name' => '',
        'other_rec_status_or_details' => '',
        'other_rec_reason_for_spup_approval' => '',
        'informed_consent_form_participants' => 'Adult participants',
        'submission_confirmation' => '1',
        'documents' => [
            'endorsementLetter' => UploadedFile::fake()->create('endorsement.pdf', 50, 'application/pdf'),
            'researchProposal' => UploadedFile::fake()->create('protocol.pdf', 120, 'application/pdf'),
            'curriculumVitae' => UploadedFile::fake()->create('cv.pdf', 80, 'application/pdf'),
        ],
    ], $overrides);
}

function recDocxText(string $path): string
{
    $archive = new ZipArchive;
    $archive->open(Storage::disk('rec')->path($path));

    try {
        $xml = $archive->getFromName('word/document.xml');
    } finally {
        $archive->close();
    }

    expect($xml)->toBeString();

    return collect()
        ->merge([...(preg_match_all('/<w:t(?: [^>]*)?>(.*?)<\/w:t>/', (string) $xml, $matches) ? $matches[1] : [])])
        ->map(fn (string $text): string => html_entity_decode($text, ENT_QUOTES | ENT_XML1))
        ->implode('');
}
