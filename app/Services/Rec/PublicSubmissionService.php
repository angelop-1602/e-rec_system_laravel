<?php

namespace App\Services\Rec;

use App\Http\Requests\Rec\StorePublicProtocolSubmissionRequest;
use App\Mail\PublicSubmissionVerificationMail;
use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\ProtocolSubmission;
use App\Models\RecSubmitter;
use App\ProtocolFileCategory;
use App\ProtocolFileFolder;
use App\ProtocolStatus;
use App\SubmissionKind;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class PublicSubmissionService
{
    public function __construct(
        public RecStorageService $storage,
        public ProtocolVersionService $versions,
    ) {}

    public function storePendingSubmission(StorePublicProtocolSubmissionRequest $request): Protocol
    {
        $protocol = DB::transaction(function () use ($request): Protocol {
            $payload = $request->protocolPayload();
            $submitter = RecSubmitter::updateOrCreate(
                ['email' => $payload['piEmailAddress']],
                [
                    'name' => $payload['piName'],
                    'contact_number' => $payload['piContactNumber'],
                    'institution' => $payload['piInstitution'],
                    'department' => $payload['piDepartment'],
                ],
            );
            $studyType = $payload['studyType'];

            $protocol = Protocol::create([
                'rec_submitter_id' => $submitter->id,
                'title' => $payload['title'],
                'short_title' => $payload['shortTitle'] ?: null,
                'status' => ProtocolStatus::PendingEmailVerification,
                'involves_human_participants' => $studyType === 'human',
                'is_animal_study' => $studyType === 'animal',
            ]);

            $protocol->forceFill([
                'protocol_code' => $this->generateProtocolCode($protocol),
            ])->save();

            $submission = $protocol->submissions()->create([
                'submission_kind' => SubmissionKind::Initial,
                'submission_number' => 1,
                'payload' => $payload,
                'submitted_by_rec_submitter_id' => $submitter->id,
                'submitted_at' => now(),
            ]);

            $protocol->forceFill([
                'current_submission_id' => $submission->id,
            ])->save();

            $version = $this->versions->createInitialVersion($protocol, $submission);
            $payload['protocolVersionNumber'] = $version->version_number;
            $submission->forceFill(['payload' => $payload])->save();
            $this->storage->provisionSubmissionFolders($protocol, $submission);

            $uploadedDocuments = $this->storePublicUploadedDocuments($request, $protocol, $submission, $submitter);

            if ($this->hasUploadedDocumentMetadata($uploadedDocuments)) {
                $submission->forceFill([
                    'payload' => $this->mergeUploadedDocumentMetadata($submission->payload, $uploadedDocuments),
                ])->save();
            }

            $protocol->recordEvent('public_submission_received', ProtocolStatus::PendingEmailVerification);

            return $protocol->load('submitter');
        });

        Mail::to($protocol->submitter->email)->send(
            new PublicSubmissionVerificationMail(
                protocol: $protocol,
                verificationUrl: URL::temporarySignedRoute(
                    'rec.submissions.verify',
                    now()->addDay(),
                    ['protocol' => $protocol->id],
                ),
            ),
        );

        return $protocol;
    }

    public function storeCorrectionSubmission(Protocol $protocol, RecSubmitter $submitter, string $responseNote, ?array $documents = null): ProtocolSubmission
    {
        return DB::transaction(function () use ($protocol, $submitter, $responseNote, $documents): ProtocolSubmission {
            $protocol->loadMissing('currentSubmission', 'currentProtocolVersion');
            $fromStatus = $protocol->status;
            $previousSubmission = $protocol->currentSubmission;
            $nextSubmissionNumber = ((int) $protocol->submissions()->max('submission_number')) + 1;
            $payload = $previousSubmission?->payload ?? [];
            $payload['trackingCorrection'] = [
                'note' => $responseNote,
                'submittedAt' => now()->toISOString(),
            ];

            $submission = $protocol->submissions()->create([
                'previous_protocol_submission_id' => $previousSubmission?->id,
                'submission_kind' => SubmissionKind::Resubmission,
                'submission_number' => $nextSubmissionNumber,
                'protocol_version_number' => $previousSubmission?->protocol_version_number ?: 1,
                'payload' => $payload,
                'submitted_by_rec_submitter_id' => $submitter->id,
                'submitted_at' => now(),
            ]);

            $version = $this->versions->attachVersionForNewSubmission(
                protocol: $protocol,
                submission: $submission,
                incrementVersion: $this->versions->statusRequiresNewVersion($fromStatus),
            );

            $payload['protocolVersionNumber'] = $version->version_number;
            $submission->forceFill(['payload' => $payload])->save();

            $toStatus = $fromStatus === ProtocolStatus::AwaitingMissingRequirements
                ? ProtocolStatus::ScreeningCompleteness
                : ProtocolStatus::Resubmitted;

            $protocol->forceFill([
                'current_submission_id' => $submission->id,
                'status' => $toStatus,
            ])->save();

            $this->storage->provisionSubmissionFolders($protocol, $submission);
            $this->storeUploadedDocuments($documents, $protocol, $submission, $submitter);
            $protocol->recordEvent('public_correction_submitted', $toStatus, $responseNote, $fromStatus);

            return $submission;
        });
    }

    /**
     * @return array{tracking_code: string, pin: string}
     */
    public function verifySubmission(Protocol $protocol): array
    {
        return DB::transaction(function () use ($protocol): array {
            $protocol->load('submitter');
            $fromStatus = $protocol->status;
            $trackingCredentials = $protocol->submitter->issueTrackingCredentials();
            $protocolCode = $protocol->protocol_code ?: $this->generateProtocolCode($protocol);

            $protocol->forceFill([
                'protocol_code' => $protocolCode,
                'status' => ProtocolStatus::Submitted,
                'email_verified_at' => now(),
                'submitted_at' => $protocol->submitted_at ?: now(),
            ])->save();

            $protocol->submitter->forceFill([
                'email_verified_at' => $protocol->submitter->email_verified_at ?: now(),
            ])->save();

            $protocol->recordEvent('public_email_verified', ProtocolStatus::Submitted, fromStatus: $fromStatus);

            return $trackingCredentials;
        });
    }

    /**
     * @param  array<string, UploadedFile>|null  $documents
     * @return array<string, array<string, mixed>>
     */
    private function storeUploadedDocuments(
        ?array $documents,
        Protocol $protocol,
        ProtocolSubmission $submission,
        RecSubmitter $submitter,
    ): array {
        $uploadedDocuments = [];

        if (! $documents) {
            return $uploadedDocuments;
        }

        foreach ($documents as $slotKey => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $slotKey = (string) $slotKey;
            $isCaseLevelFile = $slotKey === 'proofOfPayment';
            $path = $isCaseLevelFile
                ? $this->storage->storeCaseFile($file, $protocol, 'case_files/payment', $slotKey)
                : $this->storage->storeSubmittedFile($file, $protocol, $submission, $slotKey);
            $category = $this->categoryForSlot($slotKey);

            $protocolFile = $protocol->files()->create([
                'protocol_submission_id' => $isCaseLevelFile ? null : $submission->id,
                'protocol_version_id' => $isCaseLevelFile ? null : $submission->protocol_version_id,
                'disk' => RecStorageService::DISK,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'category' => $category,
                'folder_type' => $isCaseLevelFile ? ProtocolFileFolder::CasePayment : ProtocolFileFolder::SubmittedFiles,
                'slot_key' => $slotKey,
                'document_type' => $slotKey,
                'version_label' => $isCaseLevelFile ? null : 'V'.$submission->protocol_version_number,
                'uploaded_by_rec_submitter_id' => $submitter->id,
            ]);

            $uploadedDocuments[$slotKey] = $this->storedDocumentPayload($protocolFile, $file, $slotKey, $category);
        }

        return $uploadedDocuments;
    }

    /**
     * @return array{
     *     slots: array<string, array<string, mixed>>,
     *     additionalInformedConsentForms: array<string, array<string, mixed>>,
     *     assentForms: array<string, array<string, mixed>>,
     *     parentGuardianConsentForms: array<string, array<string, mixed>>,
     *     customSupportingDocuments: array<string, array<string, mixed>>
     * }
     */
    private function storePublicUploadedDocuments(
        StorePublicProtocolSubmissionRequest $request,
        Protocol $protocol,
        ProtocolSubmission $submission,
        RecSubmitter $submitter,
    ): array {
        return [
            'slots' => $this->storeUploadedDocuments($request->file('documents'), $protocol, $submission, $submitter),
            'additionalInformedConsentForms' => $this->storeConsentDocumentGroup(
                $request->file('additional_informed_consent_documents'),
                $protocol,
                $submission,
                $submitter,
            ),
            'assentForms' => $this->storeConsentDocumentGroup(
                $request->file('assent_documents'),
                $protocol,
                $submission,
                $submitter,
            ),
            'parentGuardianConsentForms' => $this->storeConsentDocumentGroup(
                $request->file('parent_guardian_consent_documents'),
                $protocol,
                $submission,
                $submitter,
            ),
            'customSupportingDocuments' => $this->storeCustomDocumentGroup(
                $request->file('custom_supporting_document_files'),
                $protocol,
                $submission,
                $submitter,
            ),
        ];
    }

    /**
     * @param  array<string, UploadedFile>|null  $documents
     * @return array<string, array<string, mixed>>
     */
    private function storeConsentDocumentGroup(
        ?array $documents,
        Protocol $protocol,
        ProtocolSubmission $submission,
        RecSubmitter $submitter,
    ): array {
        $uploadedDocuments = [];

        if (! $documents) {
            return $uploadedDocuments;
        }

        foreach ($documents as $clientId => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $slotKey = 'informedConsentForm';
            $category = ProtocolFileCategory::ConsentForm;
            $path = $this->storage->storeSubmittedFile($file, $protocol, $submission, (string) $clientId);

            $protocolFile = $protocol->files()->create([
                'protocol_submission_id' => $submission->id,
                'protocol_version_id' => $submission->protocol_version_id,
                'disk' => RecStorageService::DISK,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'category' => $category,
                'folder_type' => ProtocolFileFolder::SubmittedFiles,
                'slot_key' => $slotKey,
                'document_type' => $slotKey,
                'version_label' => 'V'.$submission->protocol_version_number,
                'uploaded_by_rec_submitter_id' => $submitter->id,
            ]);

            $uploadedDocuments[(string) $clientId] = $this->storedDocumentPayload($protocolFile, $file, $slotKey, $category);
        }

        return $uploadedDocuments;
    }

    /**
     * @param  array<string, UploadedFile>|null  $documents
     * @return array<string, array<string, mixed>>
     */
    private function storeCustomDocumentGroup(
        ?array $documents,
        Protocol $protocol,
        ProtocolSubmission $submission,
        RecSubmitter $submitter,
    ): array {
        $uploadedDocuments = [];

        if (! $documents) {
            return $uploadedDocuments;
        }

        foreach ($documents as $clientId => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $slotKey = 'otherSupportingDocument';
            $category = ProtocolFileCategory::Other;
            $path = $this->storage->storeSubmittedFile($file, $protocol, $submission, (string) $clientId);

            $protocolFile = $protocol->files()->create([
                'protocol_submission_id' => $submission->id,
                'protocol_version_id' => $submission->protocol_version_id,
                'disk' => RecStorageService::DISK,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'category' => $category,
                'folder_type' => ProtocolFileFolder::SubmittedFiles,
                'slot_key' => $slotKey,
                'document_type' => $slotKey,
                'version_label' => 'V'.$submission->protocol_version_number,
                'uploaded_by_rec_submitter_id' => $submitter->id,
            ]);

            $uploadedDocuments[(string) $clientId] = $this->storedDocumentPayload($protocolFile, $file, $slotKey, $category);
        }

        return $uploadedDocuments;
    }

    /**
     * @return array<string, mixed>
     */
    private function storedDocumentPayload(
        ProtocolFile $protocolFile,
        UploadedFile $file,
        string $slotKey,
        ProtocolFileCategory $category,
    ): array {
        return [
            'category' => $category->value,
            'fileId' => (string) $protocolFile->id,
            'mimeType' => $file->getMimeType(),
            'originalName' => $file->getClientOriginalName(),
            'slotKey' => $slotKey,
            'storageBucket' => RecStorageService::DISK,
            'storagePath' => $protocolFile->path,
            'uploadedAt' => ($protocolFile->created_at ?? now())->toISOString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $uploadedDocuments
     */
    private function hasUploadedDocumentMetadata(array $uploadedDocuments): bool
    {
        foreach ($uploadedDocuments as $documentGroup) {
            if (is_array($documentGroup) && $documentGroup !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $uploadedDocuments
     * @return array<string, mixed>
     */
    private function mergeUploadedDocumentMetadata(array $payload, array $uploadedDocuments): array
    {
        $checklist = $payload['documentChecklist'] ?? [];

        if (! is_array($checklist)) {
            $checklist = [];
        }

        $slots = $checklist['slots'] ?? [];
        $checklist['slots'] = array_replace(
            is_array($slots) ? $slots : [],
            is_array($uploadedDocuments['slots'] ?? null) ? $uploadedDocuments['slots'] : [],
        );

        foreach ([
            'additionalInformedConsentForms',
            'assentForms',
            'parentGuardianConsentForms',
            'customSupportingDocuments',
        ] as $groupKey) {
            $checklist[$groupKey] = $this->mergeUploadedDocumentGroup(
                is_array($checklist[$groupKey] ?? null) ? $checklist[$groupKey] : [],
                is_array($uploadedDocuments[$groupKey] ?? null) ? $uploadedDocuments[$groupKey] : [],
                $groupKey === 'customSupportingDocuments' ? 'label' : 'participantLabel',
            );
        }

        $payload['documentChecklist'] = $checklist;

        return $payload;
    }

    /**
     * @param  array<int, mixed>  $entries
     * @param  array<string, array<string, mixed>>  $uploadedDocuments
     * @return list<array<string, mixed>>
     */
    private function mergeUploadedDocumentGroup(array $entries, array $uploadedDocuments, string $textKey): array
    {
        $mergedEntries = collect($entries)
            ->filter(fn (mixed $entry): bool => is_array($entry))
            ->map(function (array $entry) use (&$uploadedDocuments): array {
                $clientId = (string) ($entry['clientId'] ?? '');

                if ($clientId !== '' && isset($uploadedDocuments[$clientId])) {
                    $entry['document'] = $uploadedDocuments[$clientId];
                    unset($uploadedDocuments[$clientId]);
                }

                return $entry;
            })
            ->values()
            ->all();

        foreach ($uploadedDocuments as $clientId => $document) {
            $mergedEntries[] = [
                'clientId' => $clientId,
                'document' => $document,
                $textKey => '',
            ];
        }

        return $mergedEntries;
    }

    private function categoryForSlot(string $slotKey): ProtocolFileCategory
    {
        return match ($slotKey) {
            'researchProposal' => ProtocolFileCategory::ProtocolDocument,
            'informedConsentForm' => ProtocolFileCategory::ConsentForm,
            default => ProtocolFileCategory::SupportingDocument,
        };
    }

    private function generateProtocolCode(Protocol $protocol): string
    {
        return 'SPUP_'
            .($protocol->created_at ?? now())->format('Y')
            .'_'
            .str_pad((string) $protocol->id, 4, '0', STR_PAD_LEFT)
            .'_SR_NC';
    }
}
