<?php

namespace App\Http\Controllers\Rec;

use App\CompletenessScreeningItemStatus;
use App\Http\Controllers\Controller;
use App\Models\CompletenessScreeningItem;
use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\ProtocolSubmission;
use App\ProtocolFileStatus;
use App\ProtocolStatus;
use App\ProtocolVersionStatus;
use App\Services\Rec\DocumentGenerators\InitialSubmissionDocumentGenerator;
use App\Services\Rec\ProtocolReviewCycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChairQueueController extends Controller
{
    /**
     * @var list<array{key: string, label: string, required: bool, section_key: string, section_title: string, sort_order: int}>
     */
    private const INITIAL_DOCUMENT_SLOTS = [
        ['key' => 'protocolReviewApplicationForm', 'label' => 'Form 07A Protocol Review Application Form', 'required' => true, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 5],
        ['key' => 'endorsementLetter', 'label' => "Endorsement Letter / Adviser's Certification", 'required' => true, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 10],
        ['key' => 'researchProposal', 'label' => 'Research Proposal / Study Protocol', 'required' => true, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 20],
        ['key' => 'abstract', 'label' => 'Abstract', 'required' => false, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 30],
        ['key' => 'technicalReviewApproval', 'label' => 'Technical Review Approval', 'required' => false, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 40],
        ['key' => 'proposalDefenseMinutes', 'label' => 'Minutes of Proposal Defense', 'required' => false, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 50],
        ['key' => 'curriculumVitae', 'label' => 'Curriculum Vitae of Researcher/s', 'required' => true, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 60],
        ['key' => 'informedConsentForm', 'label' => 'Informed Consent Form', 'required' => false, 'section_key' => 'consent_documents', 'section_title' => 'Consent Documents', 'sort_order' => 70],
        ['key' => 'proofOfPayment', 'label' => 'Proof of Payment of Ethics Review Fee', 'required' => false, 'section_key' => 'basic_requirements', 'section_title' => 'Basic Requirements', 'sort_order' => 80],
        ['key' => 'questionnaire', 'label' => 'Questionnaire', 'required' => false, 'section_key' => 'supplementary_documents', 'section_title' => 'Supplementary Documents', 'sort_order' => 90],
        ['key' => 'dataCollectionForms', 'label' => 'Data Collection Forms', 'required' => false, 'section_key' => 'supplementary_documents', 'section_title' => 'Supplementary Documents', 'sort_order' => 100],
        ['key' => 'productBrochure', 'label' => 'Product Brochure', 'required' => false, 'section_key' => 'supplementary_documents', 'section_title' => 'Supplementary Documents', 'sort_order' => 110],
        ['key' => 'philippineFdaAuthorization', 'label' => 'Philippine FDA Marketing Authorization or Import License', 'required' => false, 'section_key' => 'supplementary_documents', 'section_title' => 'Supplementary Documents', 'sort_order' => 120],
        ['key' => 'permitForSpecialPopulation', 'label' => 'Permit for Special Population', 'required' => false, 'section_key' => 'supplementary_documents', 'section_title' => 'Supplementary Documents', 'sort_order' => 130],
    ];

    public function index(): InertiaResponse
    {
        $protocols = Protocol::query()
            ->chairVisible()
            ->where('status', '!=', ProtocolStatus::Archived->value)
            ->with(['submitter', 'currentSubmission', 'reviewAssignments.reviewer', 'decisions'])
            ->latest()
            ->get();

        return Inertia::render('rec/chair/index', [
            'protocols' => $protocols->map(fn (Protocol $protocol): array => $this->protocolSummary($protocol))->values(),
        ]);
    }

    public function show(Protocol $protocol, InitialSubmissionDocumentGenerator $documents): InertiaResponse
    {
        abort_if($protocol->status === ProtocolStatus::PendingEmailVerification || ! $protocol->email_verified_at, 404);

        $documents->ensureForCurrentSubmission($protocol);

        $protocol->load([
            'submitter',
            'currentSubmission.files',
            'currentSubmission.screeningSession.items',
            'files',
            'submissions' => fn ($query) => $query->orderBy('submission_number'),
            'reviewCycles' => fn ($query) => $query->orderBy('cycle_number'),
            'protocolVersions' => fn ($query) => $query->orderBy('version_number'),
            'currentReviewCycle',
            'currentProtocolVersion',
            'currentApprovedProtocolVersion',
            'workflowEvents' => fn ($query) => $query->latest('created_at'),
            'reviewAssignments.reviewer',
            'reviewAssignments.submissions.issues',
            'decisions.documents',
        ]);

        return Inertia::render('rec/chair/show', [
            'protocol' => $this->protocolDetail($protocol),
        ]);
    }

    public function archive(Protocol $protocol, ProtocolReviewCycleService $reviewCycles): RedirectResponse
    {
        abort_if($protocol->status === ProtocolStatus::PendingEmailVerification || ! $protocol->email_verified_at, 404);

        $fromStatus = $protocol->status;

        $protocol->forceFill([
            'status' => ProtocolStatus::Archived,
            'archived_at' => now(),
        ])->save();

        $protocol->protocolVersions()->update([
            'status' => ProtocolVersionStatus::Archived,
        ]);

        $protocol->reviewCycles()->get()->each(fn ($cycle) => $reviewCycles->markArchived($cycle));

        $protocol->recordEvent('protocol_archived', ProtocolStatus::Archived, fromStatus: $fromStatus);

        return to_route('rec.chair.protocols.show', $protocol)
            ->with('success', 'The protocol has been archived.');
    }

    /**
     * @return array<string, mixed>
     */
    private function protocolSummary(Protocol $protocol): array
    {
        return [
            'id' => $protocol->id,
            'protocolCode' => $protocol->protocol_code,
            'title' => $protocol->title,
            'status' => $protocol->status->value,
            'statusLabel' => $protocol->status->label(),
            'reviewRoute' => $protocol->review_route?->value,
            'reviewRouteLabel' => $protocol->review_route?->label(),
            'involvesHumanParticipants' => $protocol->involves_human_participants,
            'isAnimalStudy' => $protocol->is_animal_study,
            'submitterName' => $protocol->submitter?->name,
            'submitterEmail' => $protocol->submitter?->email,
            'submittedAt' => $protocol->submitted_at?->toISOString(),
            'assignmentCount' => $protocol->reviewAssignments->count(),
            'decisionCount' => $protocol->decisions->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function initialDocumentCheck(Protocol $protocol): array
    {
        $submission = $protocol->currentSubmission;

        if (! $submission) {
            return [
                'canUpdate' => false,
                'downloadAllUrl' => null,
                'items' => [],
                'submissionKind' => null,
                'summaryNote' => null,
                'title' => 'Current Process',
            ];
        }

        $payload = is_array($submission->payload) ? $submission->payload : [];
        $screeningItems = $submission->screeningSession?->items ?? collect();
        $screeningItemMap = $this->screeningItemMap($screeningItems);
        $standardItems = collect(self::INITIAL_DOCUMENT_SLOTS)
            ->map(fn (array $slot): array => $this->standardDocumentCheckItem($protocol, $submission, $payload, $slot, $screeningItemMap));

        $items = $standardItems
            ->merge($this->consentDocumentCheckItems($protocol, $payload, $screeningItemMap))
            ->merge($this->customDocumentCheckItems($protocol, $payload, $screeningItemMap))
            ->pipe(fn (Collection $items): Collection => $items->merge($this->requestedCustomDocumentCheckItems($protocol, $screeningItems, $items)))
            ->sortBy('sortOrder')
            ->values();

        return [
            'canUpdate' => in_array($protocol->status, [
                ProtocolStatus::Submitted,
                ProtocolStatus::ScreeningCompleteness,
            ], true),
            'downloadAllUrl' => route('rec.chair.protocols.files.download-all', $protocol),
            'items' => $items,
            'submissionKind' => $submission->submission_kind->value,
            'summaryNote' => $submission->screeningSession?->summary_note,
            'title' => $submission->submission_kind->value === 'initial'
                ? 'Initial Submission Check'
                : str($submission->submission_kind->value)->replace('_', ' ')->title()->toString().' Check',
        ];
    }

    /**
     * @param  Collection<int, CompletenessScreeningItem>  $screeningItems
     * @return Collection<string, CompletenessScreeningItem>
     */
    private function screeningItemMap(Collection $screeningItems): Collection
    {
        return $screeningItems->mapWithKeys(fn (CompletenessScreeningItem $item): array => [
            $this->screeningKey($item->item_type->value, $item->item_key) => $item,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{key: string, label: string, required: bool, section_key: string, section_title: string, sort_order: int}  $slot
     * @param  Collection<string, CompletenessScreeningItem>  $screeningItemMap
     * @return array<string, mixed>
     */
    private function standardDocumentCheckItem(Protocol $protocol, ProtocolSubmission $submission, array $payload, array $slot, Collection $screeningItemMap): array
    {
        $slotKey = $slot['key'];
        $file = $this->fileForSlot($protocol, $submission, $slotKey);
        $metadata = data_get($payload, 'documentChecklist.slots.'.$slotKey);
        $label = $slotKey === 'informedConsentForm'
            ? $this->consentDocumentLabel('Informed Consent Form', (string) data_get($payload, 'documentChecklist.informedConsentFormParticipants', data_get($payload, 'documentChecklist.informedConsentFormAudience', '')))
            : $slot['label'];

        return $this->documentCheckItem(
            protocol: $protocol,
            itemType: 'document',
            itemKey: $slotKey,
            sectionKey: $slot['section_key'],
            sectionTitle: $slot['section_title'],
            label: $label,
            required: $slot['required'],
            sortOrder: $slot['sort_order'],
            file: $file,
            metadata: is_array($metadata) ? $metadata : null,
            screeningItem: $screeningItemMap->get($this->screeningKey('document', $slotKey)),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<string, CompletenessScreeningItem>  $screeningItemMap
     * @return Collection<int, array<string, mixed>>
     */
    private function consentDocumentCheckItems(Protocol $protocol, array $payload, Collection $screeningItemMap): Collection
    {
        return collect([
            ['key' => 'additionalInformedConsentForms', 'prefix' => 'consent:additional_informed_consent', 'label' => 'Informed Consent Form', 'sort_order' => 200],
            ['key' => 'assentForms', 'prefix' => 'consent:assent', 'label' => 'Assent Form', 'sort_order' => 300],
            ['key' => 'parentGuardianConsentForms', 'prefix' => 'consent:parent_guardian_consent', 'label' => 'Parent/Guardian Consent', 'sort_order' => 400],
        ])->flatMap(function (array $group) use ($protocol, $payload, $screeningItemMap): array {
            $entries = data_get($payload, 'documentChecklist.'.$group['key'], []);

            if (! is_array($entries)) {
                return [];
            }

            return collect($entries)
                ->filter(fn (mixed $entry): bool => is_array($entry))
                ->map(function (array $entry, int $index) use ($protocol, $group, $screeningItemMap): array {
                    $clientId = trim((string) ($entry['clientId'] ?? $entry['client_id'] ?? $group['key'].'-'.$index));
                    $participantLabel = trim((string) ($entry['participantLabel'] ?? $entry['audienceLabel'] ?? ''));
                    $metadata = is_array($entry['document'] ?? null) ? $entry['document'] : null;
                    $itemKey = $group['prefix'].':'.$clientId;

                    return $this->documentCheckItem(
                        protocol: $protocol,
                        itemType: 'custom_document',
                        itemKey: $itemKey,
                        sectionKey: 'consent_documents',
                        sectionTitle: 'Consent Documents',
                        label: $this->consentDocumentLabel($group['label'], $participantLabel),
                        required: false,
                        sortOrder: $group['sort_order'] + $index,
                        file: $this->fileForDocumentMetadata($protocol, $metadata),
                        metadata: $metadata,
                        screeningItem: $screeningItemMap->get($this->screeningKey('custom_document', $itemKey)),
                    );
                })
                ->all();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<string, CompletenessScreeningItem>  $screeningItemMap
     * @return Collection<int, array<string, mixed>>
     */
    private function customDocumentCheckItems(Protocol $protocol, array $payload, Collection $screeningItemMap): Collection
    {
        $entries = data_get($payload, 'documentChecklist.customSupportingDocuments', []);

        if (! is_array($entries)) {
            return collect();
        }

        return collect($entries)
            ->filter(fn (mixed $entry): bool => is_array($entry))
            ->map(function (array $entry, int $index) use ($protocol, $screeningItemMap): array {
                $clientId = trim((string) ($entry['clientId'] ?? $entry['client_id'] ?? 'custom-supporting-document-'.$index));
                $metadata = is_array($entry['document'] ?? null) ? $entry['document'] : null;
                $label = trim((string) ($entry['label'] ?? '')) ?: 'Other Supporting Document '.($index + 1);

                return $this->documentCheckItem(
                    protocol: $protocol,
                    itemType: 'custom_document',
                    itemKey: $clientId,
                    sectionKey: 'supplementary_documents',
                    sectionTitle: 'Supplementary Documents',
                    label: $label,
                    required: false,
                    sortOrder: 500 + $index,
                    file: $this->fileForDocumentMetadata($protocol, $metadata),
                    metadata: $metadata,
                    screeningItem: $screeningItemMap->get($this->screeningKey('custom_document', $clientId)),
                );
            });
    }

    /**
     * @param  Collection<int, CompletenessScreeningItem>  $screeningItems
     * @param  Collection<int, array<string, mixed>>  $existingItems
     * @return Collection<int, array<string, mixed>>
     */
    private function requestedCustomDocumentCheckItems(Protocol $protocol, Collection $screeningItems, Collection $existingItems): Collection
    {
        $existingKeys = $existingItems
            ->map(fn (array $item): string => $this->screeningKey((string) $item['itemType'], (string) $item['itemKey']))
            ->flip();

        return $screeningItems
            ->filter(fn (CompletenessScreeningItem $item): bool => $item->item_type->value === 'custom_document'
                && ! $existingKeys->has($this->screeningKey($item->item_type->value, $item->item_key))
                && trim($item->label_snapshot) !== '')
            ->sortBy('sort_order')
            ->values()
            ->map(fn (CompletenessScreeningItem $item, int $index): array => $this->documentCheckItem(
                protocol: $protocol,
                itemType: 'custom_document',
                itemKey: $item->item_key,
                sectionKey: $item->section_key ?: 'supplementary_documents',
                sectionTitle: str($item->section_key ?: 'supplementary_documents')->replace('_', ' ')->title()->toString(),
                label: $item->label_snapshot,
                required: true,
                sortOrder: $item->sort_order ?: 800 + $index,
                file: null,
                metadata: null,
                screeningItem: $item,
                isChairRequested: true,
            ));
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, mixed>
     */
    private function documentCheckItem(
        Protocol $protocol,
        string $itemType,
        string $itemKey,
        string $sectionKey,
        string $sectionTitle,
        string $label,
        bool $required,
        int $sortOrder,
        ?ProtocolFile $file,
        ?array $metadata,
        ?CompletenessScreeningItem $screeningItem,
        bool $isChairRequested = false,
    ): array {
        $fileName = $file?->original_name ?? (is_array($metadata) ? data_get($metadata, 'originalName') : null);
        $mimeType = $file?->mime_type ?? (is_array($metadata) ? data_get($metadata, 'mimeType') : null);
        $fileId = $file ? (string) $file->id : (is_array($metadata) ? data_get($metadata, 'fileId') : null);
        $fileStatusValue = $file?->status?->value ?? (is_array($metadata) ? data_get($metadata, 'status') : null);
        $fileStatus = is_string($fileStatusValue) ? ProtocolFileStatus::tryFrom($fileStatusValue) : null;

        return [
            'chairNote' => $screeningItem?->chair_note,
            'fileId' => $fileId ? (string) $fileId : null,
            'fileName' => $fileName ? (string) $fileName : null,
            'fileStatus' => $fileStatus?->value,
            'fileStatusLabel' => $fileStatus?->label(),
            'fileUrl' => $file ? route('rec.chair.protocols.files.show', ['protocol' => $protocol, 'file' => $file]) : null,
            'isChairRequested' => $isChairRequested,
            'itemKey' => $itemKey,
            'itemType' => $itemType,
            'label' => $label,
            'mimeType' => $mimeType ? (string) $mimeType : null,
            'required' => $required,
            'sectionKey' => $sectionKey,
            'sectionTitle' => $sectionTitle,
            'sortOrder' => $sortOrder,
            'status' => $screeningItem?->status->value ?? $this->defaultDocumentStatus($fileName, $required),
        ];
    }

    private function defaultDocumentStatus(mixed $fileName, bool $required): string
    {
        if ($fileName) {
            return CompletenessScreeningItemStatus::Pending->value;
        }

        return $required
            ? CompletenessScreeningItemStatus::Missing->value
            : CompletenessScreeningItemStatus::None->value;
    }

    private function fileForSlot(Protocol $protocol, ProtocolSubmission $submission, string $slotKey): ?ProtocolFile
    {
        return $protocol->files
            ->filter(fn (ProtocolFile $file): bool => $file->slot_key === $slotKey
                && ($file->protocol_submission_id === $submission->id || ($slotKey === 'proofOfPayment' && $file->protocol_submission_id === null)))
            ->sortByDesc('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    private function fileForDocumentMetadata(Protocol $protocol, ?array $metadata): ?ProtocolFile
    {
        $fileId = data_get($metadata, 'fileId');

        if (! $fileId) {
            return null;
        }

        return $protocol->files
            ->first(fn (ProtocolFile $file): bool => (string) $file->id === (string) $fileId);
    }

    private function consentDocumentLabel(string $prefix, string $participantLabel): string
    {
        $participantLabel = trim($participantLabel);

        return $participantLabel !== '' ? $prefix.' - '.$participantLabel : $prefix;
    }

    private function screeningKey(string $itemType, string $itemKey): string
    {
        return $itemType.':'.$itemKey;
    }

    /**
     * @return array<string, mixed>
     */
    private function protocolDetail(Protocol $protocol): array
    {
        return [
            ...$this->protocolSummary($protocol),
            'submitter' => [
                'name' => $protocol->submitter->name,
                'email' => $protocol->submitter->email,
                'contactNumber' => $protocol->submitter->contact_number,
                'institution' => $protocol->submitter->institution,
                'department' => $protocol->submitter->department,
            ],
            'payload' => $protocol->currentSubmission?->payload ?? [],
            'currentVersionNumber' => $protocol->currentProtocolVersion?->version_number,
            'currentApprovedVersionNumber' => $protocol->currentApprovedProtocolVersion?->version_number,
            'currentReviewCycleNumber' => $protocol->currentReviewCycle?->cycle_number,
            'initialDocumentCheck' => $this->initialDocumentCheck($protocol),
            'submissions' => $protocol->submissions->map(fn ($submission): array => [
                'id' => $submission->id,
                'submissionKind' => $submission->submission_kind->value,
                'submissionNumber' => $submission->submission_number,
                'protocolVersionNumber' => $submission->protocol_version_number,
                'status' => $submission->status->value,
                'submittedAt' => $submission->submitted_at?->toISOString(),
                'closedAt' => $submission->closed_at?->toISOString(),
            ])->values(),
            'protocolVersions' => $protocol->protocolVersions->map(fn ($version): array => [
                'id' => $version->id,
                'versionNumber' => $version->version_number,
                'status' => $version->status->value,
                'approvedAt' => $version->approved_at?->toISOString(),
                'previousVersionId' => $version->previous_protocol_version_id,
                'nextVersionId' => $version->next_protocol_version_id,
            ])->values(),
            'reviewCycles' => $protocol->reviewCycles->map(fn ($cycle): array => [
                'id' => $cycle->id,
                'cycleNumber' => $cycle->cycle_number,
                'submissionId' => $cycle->protocol_submission_id,
                'versionId' => $cycle->protocol_version_id,
                'submissionKind' => $cycle->submission_kind->value,
                'reviewRoute' => $cycle->review_route?->value,
                'reviewRouteLabel' => $cycle->review_route?->label(),
                'status' => $cycle->status->value,
                'statusLabel' => $cycle->status->label(),
                'startedAt' => $cycle->started_at?->toISOString(),
                'completedAt' => $cycle->completed_at?->toISOString(),
                'dueAt' => $cycle->due_at?->toISOString(),
                'meetingDate' => $cycle->meeting_date?->toDateString(),
                'decisionDueAt' => $cycle->decision_due_at?->toDateString(),
                'notificationSentAt' => $cycle->notification_sent_at?->toISOString(),
                'closedAt' => $cycle->closed_at?->toISOString(),
            ])->values(),
            'files' => $protocol->files->map(fn ($file): array => [
                'id' => $file->id,
                'originalName' => $file->original_name,
                'category' => $file->category->value,
                'folderType' => $file->folder_type->value,
                'slotKey' => $file->slot_key,
                'documentType' => $file->document_type,
                'versionLabel' => $file->version_label,
                'status' => $file->status->value,
                'statusLabel' => $file->status->label(),
                'createdAt' => $file->created_at?->toISOString(),
            ])->values(),
            'events' => $protocol->workflowEvents->map(fn ($event): array => [
                'eventType' => $event->event_type,
                'fromStatus' => $event->from_status,
                'toStatus' => $event->to_status,
                'notes' => $event->notes,
                'createdAt' => $event->created_at?->toISOString(),
            ])->values(),
            'assignments' => $protocol->reviewAssignments->map(fn ($assignment): array => [
                'id' => $assignment->id,
                'reviewerName' => $assignment->reviewer->name,
                'reviewRoute' => $assignment->review_route->value,
                'reviewKind' => $assignment->review_kind->value,
                'status' => $assignment->status->value,
                'dueAt' => $assignment->due_at?->toISOString(),
            ])->values(),
            'decisions' => $protocol->decisions->map(fn ($decision): array => [
                'id' => $decision->id,
                'result' => $decision->decision_result->value,
                'resultLabel' => $decision->decision_result->label(),
                'summary' => $decision->summary,
                'decisionDate' => $decision->decision_date?->toDateString(),
            ])->values(),
        ];
    }
}
