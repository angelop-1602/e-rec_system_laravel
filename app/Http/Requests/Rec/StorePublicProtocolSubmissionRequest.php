<?php

namespace App\Http\Requests\Rec;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicProtocolSubmissionRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    public const DOCUMENT_SLOT_KEYS = [
        'endorsementLetter',
        'researchProposal',
        'abstract',
        'technicalReviewApproval',
        'proposalDefenseMinutes',
        'curriculumVitae',
        'informedConsentForm',
        'proofOfPayment',
        'questionnaire',
        'dataCollectionForms',
        'productBrochure',
        'philippineFdaAuthorization',
        'permitForSpecialPopulation',
        'otherSupportingDocument',
    ];

    /**
     * @var list<string>
     */
    private const REQUIRED_DOCUMENT_SLOT_KEYS = [
        'endorsementLetter',
        'researchProposal',
        'curriculumVitae',
    ];

    /**
     * @var list<string>
     */
    private const FILE_RULES = [
        'file',
        'mimetypes:application/msword,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png',
        'max:51200',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:300'],
            'short_title' => ['nullable', 'string', 'max:120'],
            'pi_name' => ['required', 'string', 'max:160'],
            'pi_email' => ['required', 'email', 'max:160'],
            'pi_contact_number' => ['required', 'string', 'max:80'],
            'pi_position' => ['required', 'string', 'max:160'],
            'pi_position_institution' => ['nullable', 'string', 'max:200'],
            'pi_institution' => ['required', 'string', 'max:200'],
            'pi_department' => ['nullable', 'string', 'max:200'],
            'pi_address' => ['required', 'string', 'max:300'],
            'adviser_name' => ['nullable', 'string', 'max:160'],
            'advisers' => ['nullable', 'array', 'max:1'],
            'advisers.*.name' => ['nullable', 'string', 'max:160'],
            'co_researchers' => ['nullable', 'array', 'max:20'],
            'co_researchers.*.name' => ['nullable', 'string', 'max:160'],
            'co_researchers.*.position_institution' => ['nullable', 'string', 'max:200'],
            'brief_description' => ['required', 'string', 'max:4000'],
            'does_not_involve_human_participants' => ['nullable', 'boolean'],
            'uses_informed_consent' => ['nullable', 'boolean'],
            'study_type' => ['required', Rule::in(['human', 'animal', 'non_human'])],
            'risk_level' => ['nullable', Rule::in(['minimal', 'more_than_minimal', 'not_applicable'])],
            'non_human_study_kind' => ['nullable', Rule::in(['animal', 'non_human'])],
            'nature_of_study' => ['required', Rule::in(['undergraduate_thesis', 'masters_thesis', 'doctoral_dissertation', 'faculty_staff_research', 'funded_research', 'others'])],
            'nature_of_study_other' => ['nullable', 'string', 'max:200'],
            'type_of_study' => ['required', Rule::in(['social_behavioral', 'public_health_research', 'health_operations', 'biomedical_studies', 'clinical_trials', 'others'])],
            'type_of_study_other' => ['nullable', 'string', 'max:200'],
            'study_site' => ['required', Rule::in(['within_university', 'outside_university'])],
            'study_site_details' => ['nullable', 'string', 'max:300'],
            'funding_source' => ['required', Rule::in(['self_funded', 'institution_funded', 'government_funded', 'pharmaceutical_company', 'scholarship', 'research_grant', 'others'])],
            'funding_source_other' => ['nullable', 'string', 'max:200'],
            'start_date' => ['required', 'date_format:Y-m'],
            'end_date' => ['required', 'date_format:Y-m', 'after_or_equal:start_date'],
            'participant_count' => ['nullable', 'integer', 'min:1'],
            'participant_description' => ['nullable', 'string', 'max:1000'],
            'has_technical_review' => ['required', Rule::in(['yes', 'no'])],
            'has_other_rec_submission' => ['required', Rule::in(['yes', 'no'])],
            'another_rec_details' => ['nullable', 'string', 'max:2000'],
            'other_rec_name' => ['nullable', 'string', 'max:200'],
            'other_rec_status_or_details' => ['nullable', 'string', 'max:1000'],
            'other_rec_reason_for_spup_approval' => ['nullable', 'string', 'max:1000'],
            'informed_consent_form_participants' => ['nullable', 'string', 'max:120'],
            'additional_informed_consent_forms' => ['nullable', 'array', 'max:10'],
            'additional_informed_consent_forms.*.client_id' => ['nullable', 'string', 'max:120'],
            'additional_informed_consent_forms.*.participant_label' => ['nullable', 'string', 'max:120'],
            'assent_forms' => ['nullable', 'array', 'max:10'],
            'assent_forms.*.client_id' => ['nullable', 'string', 'max:120'],
            'assent_forms.*.participant_label' => ['nullable', 'string', 'max:120'],
            'parent_guardian_consent_forms' => ['nullable', 'array', 'max:10'],
            'parent_guardian_consent_forms.*.client_id' => ['nullable', 'string', 'max:120'],
            'parent_guardian_consent_forms.*.participant_label' => ['nullable', 'string', 'max:120'],
            'custom_supporting_documents' => ['nullable', 'array', 'max:10'],
            'custom_supporting_documents.*.client_id' => ['nullable', 'string', 'max:120'],
            'custom_supporting_documents.*.label' => ['nullable', 'string', 'max:300'],
            'submission_confirmation' => ['accepted'],
            'documents' => ['nullable', 'array'],
            'documents.*' => self::FILE_RULES,
            'additional_informed_consent_documents' => ['nullable', 'array'],
            'additional_informed_consent_documents.*' => self::FILE_RULES,
            'assent_documents' => ['nullable', 'array'],
            'assent_documents.*' => self::FILE_RULES,
            'parent_guardian_consent_documents' => ['nullable', 'array'],
            'parent_guardian_consent_documents.*' => self::FILE_RULES,
            'custom_supporting_document_files' => ['nullable', 'array'],
            'custom_supporting_document_files.*' => self::FILE_RULES,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function protocolPayload(): array
    {
        $studyType = $this->string('study_type')->toString();
        $doesNotInvolveHumanParticipants = $this->boolean('does_not_involve_human_participants') || $studyType !== 'human';
        $piPositionInstitution = $this->string('pi_position_institution')->trim()->toString()
            ?: collect([
                $this->string('pi_position')->trim()->toString(),
                $this->string('pi_institution')->trim()->toString(),
            ])->filter()->implode(', ');

        return [
            'advisers' => $this->advisersPayload(),
            'anotherRecDetails' => $this->anotherRecDetails(),
            'briefDescription' => $this->string('brief_description')->trim()->toString(),
            'coResearchers' => $this->coResearchersPayload(),
            'documentChecklist' => $this->documentChecklistPayload(),
            'doesNotInvolveHumanParticipants' => $doesNotInvolveHumanParticipants,
            'endDate' => $this->string('end_date')->toString(),
            'fundingSource' => $this->string('funding_source')->toString(),
            'fundingSourceOther' => $this->string('funding_source_other')->trim()->toString(),
            'hasOtherRecSubmission' => $this->string('has_other_rec_submission')->toString(),
            'hasTechnicalReview' => $this->string('has_technical_review')->toString(),
            'natureOfStudy' => $this->string('nature_of_study')->toString(),
            'natureOfStudyOther' => $this->string('nature_of_study_other')->trim()->toString(),
            'nonHumanStudyKind' => $doesNotInvolveHumanParticipants ? ($this->string('non_human_study_kind')->toString() ?: $studyType) : null,
            'otherRecName' => $this->string('other_rec_name')->trim()->toString(),
            'otherRecReasonForSpupApproval' => $this->string('other_rec_reason_for_spup_approval')->trim()->toString(),
            'otherRecStatusOrDetails' => $this->string('other_rec_status_or_details')->trim()->toString(),
            'participantCount' => $doesNotInvolveHumanParticipants ? null : ($this->integer('participant_count') ?: null),
            'participantDescription' => $doesNotInvolveHumanParticipants ? '' : $this->string('participant_description')->trim()->toString(),
            'piAddress' => $this->string('pi_address')->trim()->toString(),
            'piContactNumber' => $this->string('pi_contact_number')->trim()->toString(),
            'piDepartment' => $this->string('pi_department')->trim()->toString(),
            'piEmailAddress' => $this->string('pi_email')->lower()->trim()->toString(),
            'piInstitution' => $this->string('pi_institution')->trim()->toString(),
            'piName' => $this->string('pi_name')->trim()->toString(),
            'piPosition' => $this->string('pi_position')->trim()->toString(),
            'piPositionInstitution' => $piPositionInstitution,
            'riskLevel' => $doesNotInvolveHumanParticipants ? 'not_applicable' : $this->string('risk_level')->toString(),
            'shortTitle' => $this->string('short_title')->trim()->toString(),
            'startDate' => $this->string('start_date')->toString(),
            'studySite' => $this->string('study_site')->toString(),
            'studySiteDetails' => $this->string('study_site_details')->trim()->toString(),
            'studyType' => $studyType,
            'submissionConfirmation' => true,
            'title' => $this->string('title')->trim()->toString(),
            'typeOfStudy' => $this->string('type_of_study')->toString(),
            'typeOfStudyOther' => $this->string('type_of_study_other')->trim()->toString(),
            'usesInformedConsent' => $this->boolean('uses_informed_consent', ! $doesNotInvolveHumanParticipants),
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                if ($this->input('study_type') === 'human' && ! $this->filled('participant_count')) {
                    $validator->errors()->add('participant_count', 'Enter the number of participants for human-participant studies.');
                }

                if ($this->input('study_type') === 'human' && ! $this->filled('participant_description')) {
                    $validator->errors()->add('participant_description', 'Describe the participants for human-participant studies.');
                }

                if ($this->input('study_type') !== 'human' && ! $this->filled('non_human_study_kind')) {
                    $validator->errors()->add('non_human_study_kind', 'Choose whether the non-human study is animal-based or other non-human research.');
                }

                if ($this->input('nature_of_study') === 'others' && ! $this->filled('nature_of_study_other')) {
                    $validator->errors()->add('nature_of_study_other', 'Specify the nature of study when Others is selected.');
                }

                if ($this->input('type_of_study') === 'others' && ! $this->filled('type_of_study_other')) {
                    $validator->errors()->add('type_of_study_other', 'Specify the type of study when Others is selected.');
                }

                if ($this->input('funding_source') === 'others' && ! $this->filled('funding_source_other')) {
                    $validator->errors()->add('funding_source_other', 'Specify the funding source when Others is selected.');
                }

                if ($this->input('study_site') === 'outside_university' && ! $this->filled('study_site_details')) {
                    $validator->errors()->add('study_site_details', 'Provide the study-site details for research outside the University.');
                }

                if ($this->input('has_other_rec_submission') === 'yes' && ! $this->hasOtherRecDetails()) {
                    $validator->errors()->add('another_rec_details', 'Provide the details of the other REC submission.');
                }

                foreach (self::REQUIRED_DOCUMENT_SLOT_KEYS as $slotKey) {
                    if (! $this->hasFile('documents.'.$slotKey)) {
                        $validator->errors()->add('documents.'.$slotKey, 'Upload '.$this->documentSlotLabel($slotKey).' before final submission.');
                    }
                }

                $this->validateConsentDocumentPairs($validator, 'additional_informed_consent_forms', 'additional_informed_consent_documents', 'additional informed consent form');
                $this->validateConsentDocumentPairs($validator, 'assent_forms', 'assent_documents', 'assent form');
                $this->validateConsentDocumentPairs($validator, 'parent_guardian_consent_forms', 'parent_guardian_consent_documents', 'parent/guardian consent form');
                $this->validateCustomDocumentPairs($validator);
            },
        ];
    }

    /**
     * @return list<array{name: string}>
     */
    private function advisersPayload(): array
    {
        $adviserName = $this->string('advisers.0.name')->trim()->toString()
            ?: $this->string('adviser_name')->trim()->toString();

        return [['name' => $adviserName]];
    }

    /**
     * @return list<array{name: string, positionInstitution: string}>
     */
    private function coResearchersPayload(): array
    {
        return collect($this->input('co_researchers', []))
            ->filter(fn (mixed $entry): bool => is_array($entry))
            ->map(fn (array $entry): array => [
                'name' => trim((string) ($entry['name'] ?? '')),
                'positionInstitution' => trim((string) ($entry['position_institution'] ?? '')),
            ])
            ->filter(fn (array $entry): bool => $entry['name'] !== '' || $entry['positionInstitution'] !== '')
            ->values()
            ->all();
    }

    private function anotherRecDetails(): string
    {
        $details = $this->string('another_rec_details')->trim()->toString();

        if ($details !== '') {
            return $details;
        }

        return collect([
            $this->filled('other_rec_name')
                ? 'Name of other REC: '.$this->string('other_rec_name')->trim()->toString()
                : null,
            $this->filled('other_rec_status_or_details')
                ? 'Status or details: '.$this->string('other_rec_status_or_details')->trim()->toString()
                : null,
            $this->filled('other_rec_reason_for_spup_approval')
                ? 'Reason for also seeking SPUP REC approval: '.$this->string('other_rec_reason_for_spup_approval')->trim()->toString()
                : null,
        ])->filter()->implode("\n\n");
    }

    private function hasOtherRecDetails(): bool
    {
        return $this->filled('another_rec_details')
            || $this->filled('other_rec_name')
            || $this->filled('other_rec_status_or_details')
            || $this->filled('other_rec_reason_for_spup_approval');
    }

    /**
     * @return array{
     *     additionalInformedConsentForms: list<array{clientId: string, document: null, participantLabel: string}>,
     *     assentForms: list<array{clientId: string, document: null, participantLabel: string}>,
     *     customSupportingDocuments: list<array{clientId: string, document: null, label: string}>,
     *     informedConsentFormParticipants: string,
     *     parentGuardianConsentForms: list<array{clientId: string, document: null, participantLabel: string}>,
     *     slots: array<string, null>
     * }
     */
    private function documentChecklistPayload(): array
    {
        return [
            'additionalInformedConsentForms' => $this->consentDocumentsPayload('additional_informed_consent_forms'),
            'assentForms' => $this->consentDocumentsPayload('assent_forms'),
            'customSupportingDocuments' => $this->customDocumentsPayload(),
            'informedConsentFormParticipants' => $this->string('informed_consent_form_participants')->trim()->toString(),
            'parentGuardianConsentForms' => $this->consentDocumentsPayload('parent_guardian_consent_forms'),
            'slots' => array_fill_keys(self::DOCUMENT_SLOT_KEYS, null),
        ];
    }

    /**
     * @return list<array{clientId: string, document: null, participantLabel: string}>
     */
    private function consentDocumentsPayload(string $inputKey): array
    {
        return collect($this->input($inputKey, []))
            ->filter(fn (mixed $entry): bool => is_array($entry))
            ->map(fn (array $entry, int $index): array => [
                'clientId' => trim((string) ($entry['client_id'] ?? '')) ?: $inputKey.'-'.$index,
                'document' => null,
                'participantLabel' => trim((string) ($entry['participant_label'] ?? '')),
            ])
            ->filter(fn (array $entry): bool => $entry['participantLabel'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return list<array{clientId: string, document: null, label: string}>
     */
    private function customDocumentsPayload(): array
    {
        return collect($this->input('custom_supporting_documents', []))
            ->filter(fn (mixed $entry): bool => is_array($entry))
            ->map(fn (array $entry, int $index): array => [
                'clientId' => trim((string) ($entry['client_id'] ?? '')) ?: 'custom-supporting-document-'.$index,
                'document' => null,
                'label' => trim((string) ($entry['label'] ?? '')),
            ])
            ->filter(fn (array $entry): bool => $entry['label'] !== '')
            ->values()
            ->all();
    }

    private function validateConsentDocumentPairs(mixed $validator, string $metadataKey, string $fileKey, string $documentLabel): void
    {
        foreach ($this->input($metadataKey, []) as $index => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $clientId = trim((string) ($entry['client_id'] ?? ''));
            $participantLabel = trim((string) ($entry['participant_label'] ?? ''));

            if ($clientId === '') {
                continue;
            }

            if ($this->hasFile($fileKey.'.'.$clientId) && $participantLabel === '') {
                $validator->errors()->add($metadataKey.'.'.$index.'.participant_label', 'Enter who this '.$documentLabel.' is for.');
            }

            if ($participantLabel !== '' && ! $this->hasFile($fileKey.'.'.$clientId)) {
                $validator->errors()->add($fileKey.'.'.$clientId, 'Upload the '.$documentLabel.' for '.$participantLabel.'.');
            }
        }
    }

    private function validateCustomDocumentPairs(mixed $validator): void
    {
        foreach ($this->input('custom_supporting_documents', []) as $index => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $clientId = trim((string) ($entry['client_id'] ?? ''));
            $label = trim((string) ($entry['label'] ?? ''));

            if ($clientId === '') {
                continue;
            }

            if ($this->hasFile('custom_supporting_document_files.'.$clientId) && $label === '') {
                $validator->errors()->add('custom_supporting_documents.'.$index.'.label', 'Enter a document name for this custom supporting document.');
            }

            if ($label !== '' && ! $this->hasFile('custom_supporting_document_files.'.$clientId)) {
                $validator->errors()->add('custom_supporting_document_files.'.$clientId, 'Upload the file for '.$label.'.');
            }
        }
    }

    private function documentSlotLabel(string $slotKey): string
    {
        return match ($slotKey) {
            'endorsementLetter' => 'Endorsement Letter / Adviser Certification',
            'researchProposal' => 'Research Proposal / Study Protocol',
            'curriculumVitae' => 'Curriculum Vitae of Researchers',
            default => str($slotKey)->headline()->toString(),
        };
    }
}
