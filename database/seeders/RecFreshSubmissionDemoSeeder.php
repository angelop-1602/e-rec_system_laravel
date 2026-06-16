<?php

namespace Database\Seeders;

use App\Http\Requests\Rec\StorePublicProtocolSubmissionRequest;
use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolReviewCycleStatus;
use App\ProtocolStatus;
use App\Services\Rec\ProtocolReviewCycleService;
use App\Services\Rec\ProtocolVersionService;
use App\Services\Rec\RecStorageService;
use App\SubmissionKind;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class RecFreshSubmissionDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    private const DEMO_PIN = '123456';

    /**
     * Run the database seeds.
     */
    public function run(
        RecStorageService $storage,
        ProtocolVersionService $versions,
        ProtocolReviewCycleService $reviewCycles,
    ): void {
        foreach ($this->demoProtocols() as $demoProtocol) {
            DB::transaction(function () use ($demoProtocol, $storage, $versions, $reviewCycles): void {
                $this->removeExistingDemoProtocol($demoProtocol['protocol_code'], $storage);

                $submittedAt = now()->subDays($demoProtocol['submitted_days_ago'])->setTime(9 + $demoProtocol['submitted_days_ago'], 15);
                $submitter = RecSubmitter::query()->updateOrCreate(
                    ['email' => $demoProtocol['pi_email']],
                    [
                        'name' => $demoProtocol['pi_name'],
                        'contact_number' => $demoProtocol['pi_contact_number'],
                        'institution' => $demoProtocol['pi_institution'],
                        'department' => $demoProtocol['pi_department'],
                        'email_verified_at' => $submittedAt,
                        'tracking_code' => $demoProtocol['tracking_code'],
                        'tracking_pin_hash' => Hash::make(self::DEMO_PIN),
                        'tracking_credentials_generated_at' => $submittedAt,
                    ],
                );

                $payload = $this->payloadFor($demoProtocol, $submittedAt);

                $protocol = Protocol::query()->create([
                    'rec_submitter_id' => $submitter->id,
                    'protocol_code' => $demoProtocol['protocol_code'],
                    'title' => $demoProtocol['title'],
                    'short_title' => null,
                    'status' => ProtocolStatus::Submitted,
                    'review_route' => null,
                    'involves_human_participants' => $demoProtocol['study_type'] === 'human',
                    'is_animal_study' => $demoProtocol['study_type'] === 'animal',
                    'submitted_at' => $submittedAt,
                    'email_verified_at' => $submittedAt,
                ]);

                $submission = $protocol->submissions()->create([
                    'submission_kind' => SubmissionKind::Initial,
                    'submission_number' => 1,
                    'payload' => $payload,
                    'submitted_by_rec_submitter_id' => $submitter->id,
                    'submitted_at' => $submittedAt,
                ]);

                $protocol->forceFill([
                    'current_submission_id' => $submission->id,
                ])->save();

                $version = $versions->createInitialVersion($protocol, $submission);
                $payload['protocolVersionNumber'] = $version->version_number;
                $submission->forceFill(['payload' => $payload])->save();

                $cycle = $reviewCycles->createForSubmission(
                    protocol: $protocol,
                    submission: $submission,
                    version: $version,
                    status: ProtocolReviewCycleStatus::Submitted,
                );

                $storage->provisionSubmissionFolders($protocol, $submission);

                $uploadedDocuments = $this->seedSubmittedFiles($demoProtocol['documents'], $protocol, $submission, $submitter, $storage);
                $submission->forceFill([
                    'payload' => $this->mergeDocumentMetadata($submission->payload, $uploadedDocuments),
                ])->save();

                $protocol->workflowEvents()->create([
                    'protocol_review_cycle_id' => $cycle->id,
                    'event_type' => 'public_submission_received',
                    'to_status' => ProtocolStatus::PendingEmailVerification->value,
                    'notes' => 'Demo initial submission received from the public portal.',
                    'metadata' => ['demo' => true],
                ])->forceFill(['created_at' => $submittedAt->copy()->subMinutes(5)])->save();

                $protocol->workflowEvents()->create([
                    'protocol_review_cycle_id' => $cycle->id,
                    'event_type' => 'public_email_verified',
                    'from_status' => ProtocolStatus::PendingEmailVerification->value,
                    'to_status' => ProtocolStatus::Submitted->value,
                    'notes' => 'Demo PI email verified; waiting for chair completeness screening.',
                    'metadata' => ['demo' => true],
                ])->forceFill(['created_at' => $submittedAt])->save();
            });
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function demoProtocols(): array
    {
        $year = now()->format('Y');

        return [
            [
                'protocol_code' => "SPUP_{$year}_9901_SR_NC",
                'tracking_code' => "REC-{$year}-DEMO9901",
                'title' => 'Student Sleep Quality and Academic Performance Among Nursing Students',
                'pi_name' => 'Dr. Maria Lourdes Santos',
                'pi_email' => 'demo.pi.sleep@example.test',
                'pi_contact_number' => '09171230001',
                'pi_position' => 'Faculty Researcher',
                'pi_institution' => 'St. Paul University Philippines',
                'pi_department' => 'College of Nursing',
                'pi_address' => 'Mabini Street, Tuguegarao City, Cagayan',
                'adviser_name' => 'Dr. Elena Aquino',
                'co_researchers' => ['John Paolo Reyes', 'Alyssa Mae Domingo'],
                'brief_description' => 'A survey-based study that will examine sleep quality patterns and self-reported academic performance among nursing students.',
                'study_type' => 'human',
                'non_human_study_kind' => null,
                'nature_of_study' => 'faculty_staff_research',
                'type_of_study' => 'social_behavioral',
                'study_site' => 'within_university',
                'study_site_details' => 'College of Nursing classrooms and online survey channels',
                'funding_source' => 'self_funded',
                'start_date' => now()->subMonth()->format('Y-m'),
                'end_date' => now()->addMonths(3)->format('Y-m'),
                'participant_count' => 120,
                'participant_description' => 'Undergraduate nursing students aged 18 years old and above.',
                'informed_consent_form_participants' => 'Adult student participants',
                'submitted_days_ago' => 1,
                'documents' => [
                    ['slot_key' => 'endorsementLetter', 'original_name' => 'Endorsement_Letter_SLEEP.docx'],
                    ['slot_key' => 'researchProposal', 'original_name' => 'StudyProtocol_SLEEP_V1.pdf'],
                    ['slot_key' => 'abstract', 'original_name' => 'Abstract_SLEEP.pdf'],
                    ['slot_key' => 'curriculumVitae', 'original_name' => 'CV_PI_Santos.pdf'],
                    ['slot_key' => 'informedConsentForm', 'original_name' => 'ICF_Adult_Students_V1.pdf'],
                    ['slot_key' => 'questionnaire', 'original_name' => 'Sleep_Quality_Questionnaire.pdf'],
                    ['slot_key' => 'proofOfPayment', 'original_name' => 'REC_Fee_Receipt_SLEEP.pdf'],
                ],
            ],
            [
                'protocol_code' => "SPUP_{$year}_9902_SR_NC",
                'tracking_code' => "REC-{$year}-DEMO9902",
                'title' => 'Utilization Patterns of Library E-Resources in Graduate Research Outputs',
                'pi_name' => 'Prof. Carlo Miguel Rivera',
                'pi_email' => 'demo.pi.library@example.test',
                'pi_contact_number' => '09171230002',
                'pi_position' => 'Graduate School Faculty',
                'pi_institution' => 'St. Paul University Philippines',
                'pi_department' => 'Graduate School',
                'pi_address' => 'Mabini Street, Tuguegarao City, Cagayan',
                'adviser_name' => 'Dr. Felicia Ramos',
                'co_researchers' => ['Camille Anne Flores'],
                'brief_description' => 'A document review of anonymized library usage reports and completed graduate research outputs to identify e-resource utilization trends.',
                'study_type' => 'non_human',
                'non_human_study_kind' => 'non_human',
                'nature_of_study' => 'masters_thesis',
                'type_of_study' => 'social_behavioral',
                'study_site' => 'within_university',
                'study_site_details' => 'University library records office',
                'funding_source' => 'institution_funded',
                'start_date' => now()->subMonths(2)->format('Y-m'),
                'end_date' => now()->addMonths(2)->format('Y-m'),
                'participant_count' => null,
                'participant_description' => '',
                'informed_consent_form_participants' => '',
                'submitted_days_ago' => 2,
                'documents' => [
                    ['slot_key' => 'endorsementLetter', 'original_name' => 'Endorsement_Letter_LIBRARY.docx'],
                    ['slot_key' => 'researchProposal', 'original_name' => 'StudyProtocol_LIBRARY_V1.pdf'],
                    ['slot_key' => 'abstract', 'original_name' => 'Abstract_LIBRARY.pdf'],
                    ['slot_key' => 'curriculumVitae', 'original_name' => 'CV_PI_Rivera.pdf'],
                    ['slot_key' => 'technicalReviewApproval', 'original_name' => 'Technical_Review_LIBRARY.pdf'],
                    ['slot_key' => 'proofOfPayment', 'original_name' => 'REC_Fee_Receipt_LIBRARY.pdf'],
                ],
            ],
            [
                'protocol_code' => "SPUP_{$year}_9903_SR_NC",
                'tracking_code' => "REC-{$year}-DEMO9903",
                'title' => 'Wound Healing Activity of Selected Botanical Extract in a Rodent Model',
                'pi_name' => 'Dr. Angela Mae Villanueva',
                'pi_email' => 'demo.pi.animal@example.test',
                'pi_contact_number' => '09171230003',
                'pi_position' => 'Biomedical Researcher',
                'pi_institution' => 'St. Paul University Philippines',
                'pi_department' => 'School of Health Sciences',
                'pi_address' => 'Mabini Street, Tuguegarao City, Cagayan',
                'adviser_name' => 'Dr. Roberto Lim',
                'co_researchers' => ['Mark Joseph Tan', 'Patricia Cruz'],
                'brief_description' => 'An animal-based experimental study evaluating wound closure rate and tissue response after topical application of a botanical extract.',
                'study_type' => 'animal',
                'non_human_study_kind' => 'animal',
                'nature_of_study' => 'funded_research',
                'type_of_study' => 'biomedical_studies',
                'study_site' => 'within_university',
                'study_site_details' => 'University laboratory animal facility',
                'funding_source' => 'research_grant',
                'start_date' => now()->format('Y-m'),
                'end_date' => now()->addMonths(5)->format('Y-m'),
                'participant_count' => null,
                'participant_description' => '',
                'informed_consent_form_participants' => '',
                'submitted_days_ago' => 3,
                'documents' => [
                    ['slot_key' => 'endorsementLetter', 'original_name' => 'Endorsement_Letter_BOTANICAL.docx'],
                    ['slot_key' => 'researchProposal', 'original_name' => 'StudyProtocol_BOTANICAL_V1.pdf'],
                    ['slot_key' => 'abstract', 'original_name' => 'Abstract_BOTANICAL.pdf'],
                    ['slot_key' => 'curriculumVitae', 'original_name' => 'CV_PI_Villanueva.pdf'],
                    ['slot_key' => 'productBrochure', 'original_name' => 'Botanical_Extract_Profile.pdf'],
                    ['slot_key' => 'proofOfPayment', 'original_name' => 'REC_Fee_Receipt_BOTANICAL.pdf'],
                ],
            ],
        ];
    }

    private function removeExistingDemoProtocol(string $protocolCode, RecStorageService $storage): void
    {
        Protocol::query()
            ->where('protocol_code', $protocolCode)
            ->with('files')
            ->get()
            ->each(function (Protocol $protocol) use ($storage): void {
                Storage::disk(RecStorageService::DISK)->deleteDirectory($storage->caseDirectory($protocol));
                $protocol->forceFill([
                    'current_submission_id' => null,
                    'current_review_cycle_id' => null,
                    'current_protocol_version_id' => null,
                    'current_approved_protocol_version_id' => null,
                ])->save();
                $protocol->delete();
            });
    }

    /**
     * @param  array<string, mixed>  $demoProtocol
     * @return array<string, mixed>
     */
    private function payloadFor(array $demoProtocol, \DateTimeInterface $submittedAt): array
    {
        $studyType = $demoProtocol['study_type'];
        $doesNotInvolveHumanParticipants = $studyType !== 'human';

        return [
            'advisers' => [['name' => $demoProtocol['adviser_name']]],
            'anotherRecDetails' => '',
            'briefDescription' => $demoProtocol['brief_description'],
            'coResearchers' => collect($demoProtocol['co_researchers'])
                ->map(fn (string $name): array => ['name' => $name])
                ->values()
                ->all(),
            'documentChecklist' => [
                'additionalInformedConsentForms' => [],
                'assentForms' => [],
                'customSupportingDocuments' => [],
                'informedConsentFormParticipants' => $demoProtocol['informed_consent_form_participants'],
                'parentGuardianConsentForms' => [],
                'slots' => array_fill_keys(StorePublicProtocolSubmissionRequest::DOCUMENT_SLOT_KEYS, null),
            ],
            'doesNotInvolveHumanParticipants' => $doesNotInvolveHumanParticipants,
            'endDate' => $demoProtocol['end_date'],
            'fundingSource' => $demoProtocol['funding_source'],
            'fundingSourceOther' => '',
            'hasOtherRecSubmission' => 'no',
            'hasTechnicalReview' => 'yes',
            'natureOfStudy' => $demoProtocol['nature_of_study'],
            'natureOfStudyOther' => '',
            'nonHumanStudyKind' => $demoProtocol['non_human_study_kind'],
            'otherRecName' => '',
            'otherRecReasonForSpupApproval' => '',
            'otherRecStatusOrDetails' => '',
            'participantCount' => $demoProtocol['participant_count'],
            'participantDescription' => $demoProtocol['participant_description'],
            'piAddress' => $demoProtocol['pi_address'],
            'piContactNumber' => $demoProtocol['pi_contact_number'],
            'piDepartment' => $demoProtocol['pi_department'],
            'piEmailAddress' => $demoProtocol['pi_email'],
            'piInstitution' => $demoProtocol['pi_institution'],
            'piName' => $demoProtocol['pi_name'],
            'piPosition' => $demoProtocol['pi_position'],
            'piPositionInstitution' => $demoProtocol['pi_position'].', '.$demoProtocol['pi_institution'],
            'protocolVersionNumber' => 1,
            'riskLevel' => null,
            'startDate' => $demoProtocol['start_date'],
            'studySite' => $demoProtocol['study_site'],
            'studySiteDetails' => $demoProtocol['study_site_details'],
            'studyType' => $studyType,
            'submissionConfirmation' => true,
            'submittedAt' => $submittedAt->format(DATE_ATOM),
            'title' => $demoProtocol['title'],
            'typeOfStudy' => $demoProtocol['type_of_study'],
            'typeOfStudyOther' => '',
            'usesInformedConsent' => ! $doesNotInvolveHumanParticipants,
        ];
    }

    /**
     * @param  list<array{slot_key: string, original_name: string}>  $documents
     * @return array<string, array<string, mixed>>
     */
    private function seedSubmittedFiles(
        array $documents,
        Protocol $protocol,
        ProtocolSubmission $submission,
        RecSubmitter $submitter,
        RecStorageService $storage,
    ): array {
        $uploadedDocuments = [];

        foreach ($documents as $document) {
            $slotKey = $document['slot_key'];
            $originalName = $document['original_name'];
            $isCaseLevelFile = $slotKey === 'proofOfPayment';
            $file = UploadedFile::fake()->create($originalName, 120, $this->mimeTypeFor($originalName));
            $path = $isCaseLevelFile
                ? $storage->storeCaseFile($file, $protocol, 'case_files/payment', $slotKey)
                : $storage->storeSubmissionFolderFile($file, $protocol, $submission, ProtocolFileFolder::SubmittedFiles, $slotKey);

            $protocolFile = $protocol->files()->create([
                'protocol_submission_id' => $isCaseLevelFile ? null : $submission->id,
                'protocol_version_id' => $isCaseLevelFile ? null : $submission->protocol_version_id,
                'protocol_review_cycle_id' => $isCaseLevelFile ? null : $protocol->current_review_cycle_id,
                'disk' => RecStorageService::DISK,
                'path' => $path,
                'original_name' => $originalName,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'category' => $this->categoryForSlot($slotKey),
                'folder_type' => $isCaseLevelFile ? ProtocolFileFolder::CasePayment : ProtocolFileFolder::SubmittedFiles,
                'slot_key' => $slotKey,
                'document_type' => $slotKey,
                'version_label' => $isCaseLevelFile ? null : 'V'.$submission->protocol_version_number,
                'uploaded_by_rec_submitter_id' => $submitter->id,
            ]);

            $uploadedDocuments[$slotKey] = $this->storedDocumentPayload($protocolFile, $slotKey);
        }

        return $uploadedDocuments;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, array<string, mixed>>  $uploadedDocuments
     * @return array<string, mixed>
     */
    private function mergeDocumentMetadata(array $payload, array $uploadedDocuments): array
    {
        $payload['documentChecklist']['slots'] = array_replace(
            $payload['documentChecklist']['slots'],
            $uploadedDocuments,
        );

        return $payload;
    }

    private function categoryForSlot(string $slotKey): ProtocolFileCategory
    {
        return match ($slotKey) {
            'researchProposal' => ProtocolFileCategory::ProtocolDocument,
            'informedConsentForm' => ProtocolFileCategory::ConsentForm,
            default => ProtocolFileCategory::SupportingDocument,
        };
    }

    private function mimeTypeFor(string $filename): string
    {
        return str($filename)->lower()->endsWith('.docx')
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : 'application/pdf';
    }

    /**
     * @return array<string, mixed>
     */
    private function storedDocumentPayload(ProtocolFile $protocolFile, string $slotKey): array
    {
        return [
            'category' => $protocolFile->category->value,
            'fileId' => (string) $protocolFile->id,
            'mimeType' => $protocolFile->mime_type,
            'originalName' => $protocolFile->original_name,
            'slotKey' => $slotKey,
            'storageBucket' => $protocolFile->disk,
            'storagePath' => $protocolFile->path,
            'uploadedAt' => ($protocolFile->created_at ?? now())->toISOString(),
        ];
    }
}
