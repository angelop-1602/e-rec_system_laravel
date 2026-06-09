<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Models\Protocol;
use App\ProtocolStatus;
use App\ProtocolVersionStatus;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChairQueueController extends Controller
{
    public function index(): InertiaResponse
    {
        $protocols = Protocol::query()
            ->chairVisible()
            ->with(['submitter', 'currentSubmission', 'reviewAssignments.reviewer', 'decisions'])
            ->latest()
            ->get();

        return Inertia::render('rec/chair/index', [
            'protocols' => $protocols->map(fn (Protocol $protocol): array => $this->protocolSummary($protocol))->values(),
        ]);
    }

    public function show(Protocol $protocol): InertiaResponse
    {
        abort_if($protocol->status === ProtocolStatus::PendingEmailVerification || ! $protocol->email_verified_at, 404);

        $protocol->load([
            'submitter',
            'currentSubmission.files',
            'files',
            'submissions' => fn ($query) => $query->orderBy('submission_number'),
            'protocolVersions' => fn ($query) => $query->orderBy('version_number'),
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

    public function archive(Protocol $protocol): RedirectResponse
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
            'files' => $protocol->files->map(fn ($file): array => [
                'id' => $file->id,
                'originalName' => $file->original_name,
                'category' => $file->category->value,
                'folderType' => $file->folder_type->value,
                'slotKey' => $file->slot_key,
                'documentType' => $file->document_type,
                'versionLabel' => $file->version_label,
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
