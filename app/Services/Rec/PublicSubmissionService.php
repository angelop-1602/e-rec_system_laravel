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
use App\ProtocolFileStatus;
use App\ProtocolReviewCycleStatus;
use App\ProtocolStatus;
use App\Services\Rec\DocumentGenerators\Form07aApplicationFormGenerator;
use App\SubmissionKind;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class PublicSubmissionService
{
    public function __construct(
        public RecStorageService $storage,
        public ProtocolVersionService $versions,
        public ProtocolReviewCycleService $reviewCycles,
        public Form07aApplicationFormGenerator $form07a,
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
                'short_title' => null,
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
            $this->reviewCycles->createForSubmission(
                protocol: $protocol,
                submission: $submission,
                version: $version,
                status: ProtocolReviewCycleStatus::PendingEmailVerification,
            );
            $this->storage->provisionSubmissionFolders($protocol, $submission);

            $uploadedDocuments = $this->storePublicUploadedDocuments($request, $protocol, $submission, $submitter);
            $formPayload = $this->mergeUploadedDocumentMetadata($payload, $uploadedDocuments);
            $form07aFile = $this->form07a->generate($protocol, $submission, $formPayload);
            $uploadedDocuments['slots'][Form07aApplicationFormGenerator::SLOT_KEY] = $this->storedGeneratedDocumentPayload($form07aFile);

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

            if ($fromStatus === ProtocolStatus::AwaitingMissingRequirements) {
                return $this->storeInitialCompletenessCorrection($protocol, $submitter, $responseNote, $documents);
            }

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

            $this->reviewCycles->createForSubmission(
                protocol: $protocol,
                submission: $submission,
                version: $version,
                status: ProtocolReviewCycleStatus::Submitted,
            );
            $this->storage->provisionSubmissionFolders($protocol, $submission);
            $this->storeUploadedDocuments($documents, $protocol, $submission, $submitter);
            $protocol->recordEvent('public_correction_submitted', $toStatus, $responseNote, $fromStatus);

            return $submission;
        });
    }

    private function storeInitialCompletenessCorrection(Protocol $protocol, RecSubmitter $submitter, string $responseNote, ?array $documents = null): ProtocolSubmission
    {
        $protocol->loadMissing('currentSubmission', 'currentProtocolVersion', 'currentReviewCycle');
        $submission = $protocol->currentSubmission;

        abort_unless($submission, 422);

        $payload = is_array($submission->payload) ? $submission->payload : [];
        $replacementAudit = [];
        $uploadedDocuments = [
            'slots' => $this->storeUploadedDocuments(
                documents: $documents,
                protocol: $protocol,
                submission: $submission,
                submitter: $submitter,
                status: ProtocolFileStatus::Revised,
                replaceCurrentSlot: true,
                replacementAudit: $replacementAudit,
            ),
        ];

        $payload['trackingCorrection'] = [
            'note' => $responseNote,
            'submittedAt' => now()->toISOString(),
            'type' => 'initial_completeness_correction',
        ];

        if ($this->hasUploadedDocumentMetadata($uploadedDocuments)) {
            $payload = $this->mergeUploadedDocumentMetadata($payload, $uploadedDocuments);
        }

        $submission->forceFill(['payload' => $payload])->save();

        $protocol->forceFill([
            'status' => ProtocolStatus::ScreeningCompleteness,
        ])->save();

        if ($protocol->currentReviewCycle) {
            $this->reviewCycles->markScreening($protocol->currentReviewCycle);
        }

        $protocol->recordEvent(
            eventType: 'public_initial_correction_submitted',
            toStatus: ProtocolStatus::ScreeningCompleteness,
            notes: $responseNote,
            fromStatus: ProtocolStatus::AwaitingMissingRequirements,
            metadata: [
                'replacement_type' => 'initial_completeness_correction',
                'replaced_files' => $replacementAudit,
            ],
        );

        return $submission;
    }

    /**
     * @return array{tracking_code: string, pin: string}
     */
    public function verifySubmission(Protocol $protocol): array
    {
        return DB::transaction(function () use ($protocol): array {
            $protocol->load('submitter', 'currentReviewCycle');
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

            if ($protocol->currentReviewCycle) {
                $protocol->currentReviewCycle->forceFill([
                    'status' => ProtocolReviewCycleStatus::Submitted,
                ])->save();
            }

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
        ProtocolFileStatus $status = ProtocolFileStatus::Active,
        bool $replaceCurrentSlot = false,
        array &$replacementAudit = [],
    ): array {
        $uploadedDocuments = [];

        if (! $documents) {
            return $uploadedDocuments;
        }

        foreach ($documents as $slotKey => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $requestedDocumentKey = (string) $slotKey;
            $replacementFile = $replaceCurrentSlot
                ? $this->replacementFileForDocumentKey($protocol, $submission, $requestedDocumentKey)
                : null;

            if ($replaceCurrentSlot && str_starts_with($requestedDocumentKey, 'file:') && ! $replacementFile) {
                continue;
            }

            $slotKey = $replacementFile?->slot_key ?: $requestedDocumentKey;
            $documentType = $replacementFile?->document_type ?: $slotKey;
            $isCaseLevelFile = $replacementFile
                ? $replacementFile->folder_type === ProtocolFileFolder::CasePayment
                : $slotKey === 'proofOfPayment';
            $folderType = $isCaseLevelFile ? ProtocolFileFolder::CasePayment : ProtocolFileFolder::SubmittedFiles;
            $category = $replacementFile?->category ?: $this->categoryForSlot($slotKey);

            if (! $replacementFile && $replaceCurrentSlot) {
                $replacementFile = $this->currentFileForSlot($protocol, $submission, $slotKey, $isCaseLevelFile);
            }

            $path = $isCaseLevelFile
                ? $this->storage->storeCaseFile($file, $protocol, 'case_files/payment', $documentType)
                : $this->storage->storeSubmittedFile($file, $protocol, $submission, $documentType);
            $fileAttributes = [
                'protocol_submission_id' => $isCaseLevelFile ? null : $submission->id,
                'protocol_version_id' => $isCaseLevelFile ? null : $submission->protocol_version_id,
                'protocol_review_cycle_id' => $isCaseLevelFile ? null : $protocol->current_review_cycle_id,
                'disk' => RecStorageService::DISK,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'category' => $category,
                'folder_type' => $folderType,
                'slot_key' => $slotKey,
                'document_type' => $documentType,
                'version_label' => $isCaseLevelFile ? null : 'V'.$submission->protocol_version_number,
                'status' => $status,
                'uploaded_by_rec_submitter_id' => $submitter->id,
            ];

            if ($replacementFile) {
                $oldFile = [
                    'file_id' => $replacementFile->id,
                    'slot_key' => $slotKey,
                    'original_name' => $replacementFile->original_name,
                    'path' => $replacementFile->path,
                    'disk' => $replacementFile->disk,
                    'requested_document_key' => $requestedDocumentKey,
                ];

                $replacementFile->forceFill($fileAttributes)->save();
                Storage::disk((string) $oldFile['disk'])->delete((string) $oldFile['path']);

                $replacementAudit[] = [
                    ...$oldFile,
                    'new_original_name' => $replacementFile->original_name,
                    'new_path' => $replacementFile->path,
                    'replaced_at' => now()->toISOString(),
                ];

                $protocolFile = $replacementFile;
            } else {
                $protocolFile = $protocol->files()->create($fileAttributes);

                if ($replaceCurrentSlot) {
                    $replacementAudit[] = [
                        'file_id' => $protocolFile->id,
                        'slot_key' => $slotKey,
                        'original_name' => null,
                        'path' => null,
                        'disk' => null,
                        'requested_document_key' => $requestedDocumentKey,
                        'new_original_name' => $protocolFile->original_name,
                        'new_path' => $protocolFile->path,
                        'replaced_at' => now()->toISOString(),
                    ];
                }
            }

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
                'protocol_review_cycle_id' => $protocol->current_review_cycle_id,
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
                'status' => ProtocolFileStatus::Active,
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
                'protocol_review_cycle_id' => $protocol->current_review_cycle_id,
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
                'status' => ProtocolFileStatus::Active,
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
            'status' => $protocolFile->status->value,
            'storageBucket' => RecStorageService::DISK,
            'storagePath' => $protocolFile->path,
            'uploadedAt' => ($protocolFile->created_at ?? now())->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function storedGeneratedDocumentPayload(ProtocolFile $protocolFile): array
    {
        return [
            'category' => $protocolFile->category->value,
            'fileId' => (string) $protocolFile->id,
            'mimeType' => $protocolFile->mime_type,
            'originalName' => $protocolFile->original_name,
            'slotKey' => $protocolFile->slot_key,
            'status' => $protocolFile->status->value,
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
            Form07aApplicationFormGenerator::SLOT_KEY => ProtocolFileCategory::SubmissionForm,
            'researchProposal' => ProtocolFileCategory::ProtocolDocument,
            'informedConsentForm' => ProtocolFileCategory::ConsentForm,
            default => ProtocolFileCategory::SupportingDocument,
        };
    }

    private function currentFileForSlot(Protocol $protocol, ProtocolSubmission $submission, string $slotKey, bool $isCaseLevelFile): ?ProtocolFile
    {
        return $protocol->files()
            ->where('slot_key', $slotKey)
            ->when(
                $isCaseLevelFile,
                fn ($query) => $query
                    ->whereNull('protocol_submission_id')
                    ->where('folder_type', ProtocolFileFolder::CasePayment->value),
                fn ($query) => $query
                    ->where('protocol_submission_id', $submission->id)
                    ->where('folder_type', ProtocolFileFolder::SubmittedFiles->value),
            )
            ->latest('id')
            ->first();
    }

    private function replacementFileForDocumentKey(Protocol $protocol, ProtocolSubmission $submission, string $documentKey): ?ProtocolFile
    {
        if (! str_starts_with($documentKey, 'file:')) {
            return null;
        }

        $fileId = substr($documentKey, 5);

        if (! ctype_digit($fileId)) {
            return null;
        }

        return $protocol->files()
            ->whereKey((int) $fileId)
            ->where(function ($query) use ($submission): void {
                $query
                    ->where('protocol_submission_id', $submission->id)
                    ->orWhereNull('protocol_submission_id');
            })
            ->first();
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
