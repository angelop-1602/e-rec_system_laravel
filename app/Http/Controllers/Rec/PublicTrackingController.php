<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StoreTrackingCorrectionRequest;
use App\Http\Requests\Rec\VerifyTrackingAccessRequest;
use App\Models\Protocol;
use App\Models\RecSubmitter;
use App\ProtocolStatus;
use App\Services\Rec\PublicSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicTrackingController extends Controller
{
    public function create(): InertiaResponse
    {
        return Inertia::render('rec/tracking/index');
    }

    public function authenticate(VerifyTrackingAccessRequest $request): RedirectResponse
    {
        $trackingCode = $request->string('tracking_code')->upper()->trim()->toString();
        $submitter = RecSubmitter::where('tracking_code', $trackingCode)->first();

        if (! $submitter || ! $submitter->hasTrackingPin($request->string('pin')->toString())) {
            throw ValidationException::withMessages([
                'pin' => 'The tracking code and PIN combination is invalid.',
            ]);
        }

        $request->session()->put($this->sessionKey($submitter->tracking_code), $submitter->id);

        return to_route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code]);
    }

    public function show(Request $request, string $trackingCode): InertiaResponse|RedirectResponse
    {
        $submitter = $this->submitterForTrackingSession($request, $trackingCode);

        if (! $submitter) {
            return to_route('rec.tracking.create')
                ->with('error', 'Enter the tracking code and PIN to view this REC record.');
        }

        $submitter->load([
            'protocols' => fn ($query) => $query
                ->chairVisible()
                ->with([
                    'currentSubmission.files',
                    'files',
                    'workflowEvents' => fn ($events) => $events->latest('created_at'),
                    'decisions.documents',
                ])
                ->latest(),
        ]);

        return Inertia::render('rec/tracking/show', [
            'trackingCode' => $submitter->tracking_code,
            'submitter' => [
                'name' => $submitter->name,
                'email' => $submitter->email,
                'institution' => $submitter->institution,
            ],
            'protocols' => $submitter->protocols->map(fn (Protocol $protocol): array => $this->protocolPayload($protocol))->values(),
        ]);
    }

    public function storeCorrection(
        StoreTrackingCorrectionRequest $request,
        string $trackingCode,
        Protocol $protocol,
        PublicSubmissionService $submissions,
    ): RedirectResponse {
        $submitter = $this->submitterForTrackingSession($request, $trackingCode);

        abort_unless($submitter && $protocol->rec_submitter_id === $submitter->id, 403);
        abort_unless($protocol->needsSubmitterAction(), 403);

        /** @var array<string, \Illuminate\Http\UploadedFile>|null $documents */
        $documents = $request->file('documents');

        $submissions->storeCorrectionSubmission(
            protocol: $protocol,
            submitter: $submitter,
            responseNote: $request->string('pi_response_note')->trim()->toString(),
            documents: $documents,
        );

        return to_route('rec.tracking.show', ['trackingCode' => $submitter->tracking_code])
            ->with('success', 'The correction has been submitted to the REC chair.');
    }

    public function logout(Request $request, string $trackingCode): RedirectResponse
    {
        $request->session()->forget($this->sessionKey($trackingCode));

        return to_route('rec.tracking.create');
    }

    private function submitterForTrackingSession(Request $request, string $trackingCode): ?RecSubmitter
    {
        $normalizedTrackingCode = str($trackingCode)->upper()->trim()->toString();
        $submitterId = $request->session()->get($this->sessionKey($normalizedTrackingCode));

        if (! $submitterId) {
            return null;
        }

        return RecSubmitter::whereKey($submitterId)
            ->where('tracking_code', $normalizedTrackingCode)
            ->first();
    }

    private function sessionKey(string $trackingCode): string
    {
        return 'rec_tracking.'.str($trackingCode)->upper()->trim()->toString();
    }

    /**
     * @return array<string, mixed>
     */
    private function protocolPayload(Protocol $protocol): array
    {
        return [
            'id' => $protocol->id,
            'protocolCode' => $protocol->protocol_code,
            'title' => $protocol->title,
            'shortTitle' => $protocol->short_title,
            'status' => $protocol->status->value,
            'statusLabel' => $protocol->status->label(),
            'reviewRoute' => $protocol->review_route?->value,
            'reviewRouteLabel' => $protocol->review_route?->label(),
            'needsSubmitterAction' => $protocol->needsSubmitterAction(),
            'submittedAt' => $protocol->submitted_at?->toISOString(),
            'decisionAt' => $protocol->decision_at?->toISOString(),
            'files' => $protocol->files->map(fn ($file): array => [
                'id' => $file->id,
                'originalName' => $file->original_name,
                'category' => $file->category->value,
                'slotKey' => $file->slot_key,
                'createdAt' => $file->created_at?->toISOString(),
            ])->values(),
            'events' => $protocol->workflowEvents
                ->reject(fn ($event): bool => $event->to_status === ProtocolStatus::PendingEmailVerification->value)
                ->map(fn ($event): array => [
                    'eventType' => $event->event_type,
                    'fromStatus' => $event->from_status,
                    'toStatus' => $event->to_status,
                    'notes' => $event->notes,
                    'createdAt' => $event->created_at?->toISOString(),
                ])
                ->values(),
            'decisions' => $protocol->decisions->map(fn ($decision): array => [
                'id' => $decision->id,
                'result' => $decision->decision_result->value,
                'resultLabel' => $decision->decision_result->label(),
                'summary' => $decision->summary,
                'decisionDate' => $decision->decision_date?->toDateString(),
                'documents' => $decision->documents->map(fn ($document): array => [
                    'id' => $document->id,
                    'documentType' => $document->document_type->value,
                    'generatedAt' => $document->generated_at?->toISOString(),
                ])->values(),
            ])->values(),
        ];
    }
}
