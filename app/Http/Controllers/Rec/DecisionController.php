<?php

namespace App\Http\Controllers\Rec;

use App\DecisionDocumentType;
use App\DecisionResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StoreDecisionRequest;
use App\Mail\PublicDecisionIssuedMail;
use App\Models\Decision;
use App\Models\Protocol;
use App\ProtocolStatus;
use App\ReviewRoute;
use App\Services\Rec\ProtocolReviewCycleService;
use App\Services\Rec\ProtocolVersionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class DecisionController extends Controller
{
    public function store(StoreDecisionRequest $request, Protocol $protocol, ProtocolVersionService $versions, ProtocolReviewCycleService $reviewCycles): RedirectResponse
    {
        abort_if($protocol->status === ProtocolStatus::PendingEmailVerification || ! $protocol->email_verified_at, 404);
        abort_unless($protocol->current_submission_id && $protocol->review_route, 422);

        $decisionResult = DecisionResult::from($request->string('decision_result')->toString());
        $this->ensureDecisionMatchesRoute($protocol->review_route, $decisionResult);

        $decision = DB::transaction(function () use ($request, $protocol, $decisionResult, $versions, $reviewCycles): Decision {
            $fromStatus = $protocol->status;
            $toStatus = $this->statusForDecision($decisionResult);
            $cycle = $reviewCycles->ensureForCurrentSubmission($protocol);

            $decision = Decision::updateOrCreate(
                [
                    'protocol_id' => $protocol->id,
                    'protocol_submission_id' => $protocol->current_submission_id,
                ],
                [
                    'protocol_review_cycle_id' => $cycle?->id,
                    'review_route' => $protocol->review_route,
                    'decision_result' => $decisionResult,
                    'decided_by' => $request->user()?->id,
                    'meeting_date' => $request->date('meeting_date'),
                    'decision_date' => $request->date('decision_date'),
                    'summary' => $request->string('summary')->trim()->toString() ?: null,
                    'payload' => $request->input('payload', []),
                    'issued_at' => now(),
                ],
            );

            $documentType = $this->documentTypeForDecision($decisionResult);

            $decision->documents()->updateOrCreate(
                ['document_type' => $documentType],
                [
                    'protocol_review_cycle_id' => $cycle?->id,
                    'protocol_id' => $protocol->id,
                    'payload' => [
                        'template' => $this->templateForDocument($documentType),
                    ],
                    'generated_by' => $request->user()?->id,
                    'generated_at' => now(),
                ],
            );

            $protocol->forceFill([
                'status' => $toStatus,
                'decision_at' => now(),
            ])->save();

            $versions->closeCurrentSubmissionForDecision($protocol, $decisionResult);
            if ($cycle) {
                $reviewCycles->markDecisionIssued($cycle, $request->date('meeting_date'));
            }
            $protocol->recordEvent('chair_issued_decision', $toStatus, $decision->summary, $fromStatus);

            return $decision->load('protocol.submitter');
        });

        Mail::to($decision->protocol->submitter->email)->send(new PublicDecisionIssuedMail(
            decision: $decision,
            trackingUrl: route('rec.tracking.show', ['trackingCode' => $decision->protocol->submitter->tracking_code]),
        ));

        return to_route('rec.chair.protocols.show', $protocol)
            ->with('success', 'Decision has been issued.');
    }

    private function ensureDecisionMatchesRoute(ReviewRoute $reviewRoute, DecisionResult $decisionResult): void
    {
        $allowedResults = match ($reviewRoute) {
            ReviewRoute::Exempted => [
                DecisionResult::QualifiedForExemption,
                DecisionResult::UnqualifiedForExemption,
            ],
            ReviewRoute::Expedited, ReviewRoute::FullBoard => [
                DecisionResult::Approved,
                DecisionResult::MinorModificationsRequired,
                DecisionResult::MajorModificationsRequired,
                DecisionResult::Disapproved,
            ],
        };

        if (! in_array($decisionResult, $allowedResults, true)) {
            throw ValidationException::withMessages([
                'decision_result' => 'The selected decision result does not match the protocol review route.',
            ]);
        }
    }

    private function statusForDecision(DecisionResult $decisionResult): ProtocolStatus
    {
        return match ($decisionResult) {
            DecisionResult::QualifiedForExemption => ProtocolStatus::QualifiedForExemption,
            DecisionResult::UnqualifiedForExemption => ProtocolStatus::UnqualifiedForExemption,
            DecisionResult::Approved => ProtocolStatus::Approved,
            DecisionResult::MinorModificationsRequired => ProtocolStatus::RevisionsRequiredMinor,
            DecisionResult::MajorModificationsRequired => ProtocolStatus::RevisionsRequiredMajor,
            DecisionResult::Disapproved => ProtocolStatus::Disapproved,
        };
    }

    private function documentTypeForDecision(DecisionResult $decisionResult): DecisionDocumentType
    {
        return match ($decisionResult) {
            DecisionResult::QualifiedForExemption => DecisionDocumentType::CertificateOfExemption,
            DecisionResult::Approved => DecisionDocumentType::Form08CApprovalCertificate,
            default => DecisionDocumentType::Form08BDecisionNotice,
        };
    }

    private function templateForDocument(DecisionDocumentType $documentType): string
    {
        return match ($documentType) {
            DecisionDocumentType::CertificateOfExemption => 'public/rec-forms/2.B. Review Proper (Exempted-No Human)/Form 04B Certificate of Exemption from review.docx',
            DecisionDocumentType::Form08CApprovalCertificate => 'public/rec-forms/3. Decision + Resubmission Cycle/Form 08C Certificate of Approval.docx',
            default => 'public/rec-forms/3. Decision + Resubmission Cycle/Form 08B Notification of SPUP REC Decision.docx',
        };
    }
}
