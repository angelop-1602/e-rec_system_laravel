<?php

namespace App\Services\Rec\DocumentGenerators;

use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\ProtocolSubmission;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolFileStatus;
use App\Services\Rec\RecStorageService;
use Illuminate\Support\Facades\Storage;

class Form07aApplicationFormGenerator
{
    public const DOCUMENT_TYPE = 'form07aProtocolReviewApplication';

    public const ORIGINAL_NAME = 'Form 07A Protocol Review Application Form.docx';

    public const SLOT_KEY = 'protocolReviewApplicationForm';

    private const TEMPLATE_PATH = 'rec-forms/1. Initial Submission/Form 07A Protocol Review Application Form.docx';

    public function __construct(
        private readonly DocxTemplateFiller $templates,
        private readonly RecStorageService $storage,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function generate(Protocol $protocol, ProtocolSubmission $submission, array $payload): ProtocolFile
    {
        $existingFile = $this->existingFile($protocol, $submission);

        if ($existingFile && $this->storedFileExists($existingFile)) {
            return $existingFile;
        }

        $contents = $this->templates->fillToString(
            public_path(self::TEMPLATE_PATH),
            $this->replacements($protocol, $submission, $payload),
        );
        $path = $this->storage->storeGeneratedSubmissionFile(
            contents: $contents,
            protocol: $protocol,
            submission: $submission,
            folder: ProtocolFileFolder::SubmittedFiles,
            documentType: self::DOCUMENT_TYPE,
            originalName: self::ORIGINAL_NAME,
        );

        $attributes = [
            'protocol_submission_id' => $submission->id,
            'protocol_version_id' => $submission->protocol_version_id,
            'protocol_review_cycle_id' => $protocol->current_review_cycle_id,
            'disk' => RecStorageService::DISK,
            'path' => $path,
            'original_name' => self::ORIGINAL_NAME,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'size' => strlen($contents),
            'category' => ProtocolFileCategory::SubmissionForm,
            'folder_type' => ProtocolFileFolder::SubmittedFiles,
            'slot_key' => self::SLOT_KEY,
            'document_type' => self::DOCUMENT_TYPE,
            'version_label' => 'V'.$submission->protocol_version_number,
            'status' => ProtocolFileStatus::Active,
        ];

        if ($existingFile) {
            $existingFile->forceFill($attributes)->save();

            return $existingFile->refresh();
        }

        return $protocol->files()->create($attributes);
    }

    private function existingFile(Protocol $protocol, ProtocolSubmission $submission): ?ProtocolFile
    {
        return $protocol->files()
            ->where('protocol_submission_id', $submission->id)
            ->where('folder_type', ProtocolFileFolder::SubmittedFiles->value)
            ->where('slot_key', self::SLOT_KEY)
            ->where('document_type', self::DOCUMENT_TYPE)
            ->latest('id')
            ->first();
    }

    private function storedFileExists(ProtocolFile $file): bool
    {
        if (! $file->path) {
            return false;
        }

        return Storage::disk($file->disk ?: RecStorageService::DISK)->exists($file->path);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string|null>
     */
    private function replacements(Protocol $protocol, ProtocolSubmission $submission, array $payload): array
    {
        $replacements = [
            'PROTOCOL_CODE' => $protocol->protocol_code,
            'PROTOCOL_TITLE' => $this->stringValue($payload, 'title'),
            'PI_NAME' => $this->stringValue($payload, 'piName'),
            'PI_POSITION' => $this->stringValue($payload, 'piPositionInstitution')
                ?: $this->stringValue($payload, 'piPosition'),
            'PI_ADDRESS' => $this->stringValue($payload, 'piAddress'),
            'PI_CONTACT_NUMBER' => $this->stringValue($payload, 'piContactNumber'),
            'PI_EMAIL' => $this->stringValue($payload, 'piEmailAddress'),
            'NATURE_OF_STUDY_OTHER_TEXT' => $this->stringValue($payload, 'natureOfStudyOther'),
            'TYPE_OF_STUDY_OTHER_TEXT' => $this->stringValue($payload, 'typeOfStudyOther'),
            'STUDY_SITE_DETAILS' => $this->studySiteDetails($payload),
            'FUNDING_SOURCE_OTHER_TEXT' => $this->stringValue($payload, 'fundingSourceOther'),
            'DATE_STUDY_START' => $this->monthYear($this->stringValue($payload, 'startDate')),
            'DATE_STUDY_END' => $this->monthYear($this->stringValue($payload, 'endDate')),
            'NUMBER_OF_PARTICIPANTS' => $this->numberOfParticipants($payload),
            'PARTICIPANT_DESCRIPTION' => $this->stringValue($payload, 'participantDescription'),
            'BRIEF_DESCRIPTION' => $this->stringValue($payload, 'briefDescription'),
            'PERMIT_FOR_SPECIAL_POPULATION_TEXT' => '',
            'DOCUMENT_CHECKLIST_OTHER_TEXT' => $this->customSupportingDocumentLabels($payload),
            'DATE_INITIAL_SUBMISSION' => ($submission->submitted_at ?: now())->format('F j, Y'),
            'CB_DOCUMENT_COMPLETENESS_COMPLETE' => $this->uncheckedBox(),
            'CB_DOCUMENT_COMPLETENESS_INCOMPLETE' => $this->uncheckedBox(),
            'SCREENING_REMARKS' => '',
            'DATE_SCREENING_COMPLETED' => '',
            'SCREENED_BY_NAME' => '',
        ];

        foreach ($this->numberedNames($payload, 'coResearchers', 'CO_RESEARCHER', 10) as $key => $value) {
            $replacements[$key] = $value;
        }

        foreach ($this->numberedNames($payload, 'advisers', 'ADVISER', 5) as $key => $value) {
            $replacements[$key] = $value;
        }

        return [
            ...$replacements,
            ...$this->choiceReplacements('CB_NATURE_OF_STUDY', [
                'UNDERGRADUATE_THESIS' => 'undergraduate_thesis',
                'MASTERS_THESIS' => 'masters_thesis',
                'DOCTORAL_DISSERTATION' => 'doctoral_dissertation',
                'FACULTY_STAFF_RESEARCH' => 'faculty_staff_research',
                'FUNDED_RESEARCH' => 'funded_research',
                'OTHER' => 'others',
            ], $this->stringValue($payload, 'natureOfStudy')),
            ...$this->choiceReplacements('CB_TYPE_OF_STUDY', [
                'SOCIAL_BEHAVIORAL' => 'social_behavioral',
                'PUBLIC_HEALTH_RESEARCH' => 'public_health_research',
                'HEALTH_OPERATIONS' => 'health_operations',
                'BIOMEDICAL_STUDIES' => 'biomedical_studies',
                'CLINICAL_TRIALS' => 'clinical_trials',
                'OTHER' => 'others',
            ], $this->stringValue($payload, 'typeOfStudy')),
            ...$this->choiceReplacements('CB_STUDY_SITE', [
                'WITHIN_UNIVERSITY' => 'within_university',
                'OUTSIDE_UNIVERSITY' => 'outside_university',
            ], $this->stringValue($payload, 'studySite')),
            ...$this->choiceReplacements('CB_FUNDING_SOURCE', [
                'SELF_FUNDED' => 'self_funded',
                'INSTITUTION_FUNDED' => 'institution_funded',
                'GOVERNMENT_FUNDED' => 'government_funded',
                'PHARMACEUTICAL_COMPANY' => 'pharmaceutical_company',
                'SCHOLARSHIP' => 'scholarship',
                'RESEARCH_GRANT' => 'research_grant',
                'OTHER' => 'others',
            ], $this->stringValue($payload, 'fundingSource')),
            ...$this->yesNoReplacements('CB_UNDERWENT_TECHNICAL_REVIEW', $this->stringValue($payload, 'hasTechnicalReview')),
            ...$this->yesNoReplacements('CB_SUBMITTED_TO_OTHER_REC', $this->stringValue($payload, 'hasOtherRecSubmission')),
            ...$this->documentChecklistReplacements($payload),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private function documentChecklistReplacements(array $payload): array
    {
        return [
            'CB_DOCUMENT_CHECKLIST_ENDORSEMENT_LETTER_ADVISER_CERTIFICATION' => $this->documentCheckbox($payload, 'endorsementLetter'),
            'CB_DOCUMENT_CHECKLIST_RESEARCH_PROPOSAL_STUDY_PROTOCOL' => $this->documentCheckbox($payload, 'researchProposal'),
            'CB_DOCUMENT_CHECKLIST_ABSTRACT' => $this->documentCheckbox($payload, 'abstract'),
            'CB_DOCUMENT_CHECKLIST_TECHNICAL_REVIEW_APPROVAL' => $this->documentCheckbox($payload, 'technicalReviewApproval'),
            'CB_DOCUMENT_CHECKLIST_MINUTES_OF_PROPOSAL_DEFENSE' => $this->documentCheckbox($payload, 'proposalDefenseMinutes'),
            'CB_DOCUMENT_CHECKLIST_CURRICULUM_VITAE_OF_RESEARCHERS' => $this->documentCheckbox($payload, 'curriculumVitae'),
            'CB_DOCUMENT_CHECKLIST_INFORMED_CONSENT_FORM' => $this->documentCheckbox($payload, 'informedConsentForm'),
            'CB_DOCUMENT_CHECKLIST_PROOF_OF_PAYMENT_OF_ETHICS_REVIEW_FEE' => $this->documentCheckbox($payload, 'proofOfPayment'),
            'CB_DOCUMENT_CHECKLIST_QUESTIONNAIRE' => $this->documentCheckbox($payload, 'questionnaire'),
            'CB_DOCUMENT_CHECKLIST_DATA_COLLECTION_FORMS' => $this->documentCheckbox($payload, 'dataCollectionForms'),
            'CB_DOCUMENT_CHECKLIST_PRODUCT_BROCHURE' => $this->documentCheckbox($payload, 'productBrochure'),
            'CB_DOCUMENT_CHECKLIST_PHILIPPINE_FDA_MARKETING_AUTHORIZATION_OR_IMPORT_LICENSE' => $this->documentCheckbox($payload, 'philippineFdaAuthorization'),
            'CB_DOCUMENT_CHECKLIST_PERMIT_FOR_SPECIAL_POPULATION' => $this->documentCheckbox($payload, 'permitForSpecialPopulation'),
            'CB_DOCUMENT_CHECKLIST_OTHERS' => $this->customSupportingDocumentLabels($payload) !== '' ? $this->checkedBox() : $this->uncheckedBox(),
        ];
    }

    /**
     * @param  array<string, string>  $choices
     * @return array<string, string>
     */
    private function choiceReplacements(string $prefix, array $choices, string $selected): array
    {
        return collect($choices)
            ->mapWithKeys(fn (string $value, string $key): array => [
                $prefix.'_'.$key => $selected === $value ? $this->checkedBox() : $this->uncheckedBox(),
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function yesNoReplacements(string $prefix, string $selected): array
    {
        return [
            $prefix.'_YES' => $selected === 'yes' ? $this->checkedBox() : $this->uncheckedBox(),
            $prefix.'_NO' => $selected === 'no' ? $this->checkedBox() : $this->uncheckedBox(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private function numberedNames(array $payload, string $payloadKey, string $placeholderPrefix, int $limit): array
    {
        $entries = collect(data_get($payload, $payloadKey, []))
            ->filter(fn (mixed $entry): bool => is_array($entry))
            ->map(fn (array $entry): string => trim((string) ($entry['name'] ?? '')))
            ->filter()
            ->values();

        return collect(range(1, $limit))
            ->mapWithKeys(fn (int $number): array => [
                $placeholderPrefix.'_'.$number.'_NAME' => $entries->get($number - 1, ''),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function documentCheckbox(array $payload, string $slotKey): string
    {
        return data_get($payload, 'documentChecklist.slots.'.$slotKey) ? $this->checkedBox() : $this->uncheckedBox();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function customSupportingDocumentLabels(array $payload): string
    {
        return collect(data_get($payload, 'documentChecklist.customSupportingDocuments', []))
            ->filter(fn (mixed $entry): bool => is_array($entry) && filled($entry['label'] ?? null))
            ->pluck('label')
            ->implode(', ');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function studySiteDetails(array $payload): string
    {
        return $this->stringValue($payload, 'studySite') === 'outside_university'
            ? $this->stringValue($payload, 'studySiteDetails')
            : '';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function numberOfParticipants(array $payload): string
    {
        if ((bool) data_get($payload, 'doesNotInvolveHumanParticipants')) {
            return 'N/A';
        }

        return $this->stringValue($payload, 'participantCount');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function stringValue(array $payload, string $key): string
    {
        $value = data_get($payload, $key);

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function monthYear(string $value): string
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $value)) {
            return $value;
        }

        $date = date_create_from_format('!Y-m', $value);

        return $date ? $date->format('F Y') : $value;
    }

    private function checkedBox(): string
    {
        return "\u{2612}";
    }

    private function uncheckedBox(): string
    {
        return "\u{2610}";
    }
}
