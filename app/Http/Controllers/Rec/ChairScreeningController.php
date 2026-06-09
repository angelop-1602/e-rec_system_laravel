<?php

namespace App\Http\Controllers\Rec;

use App\CompletenessScreeningItemStatus;
use App\CompletenessScreeningItemType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StoreCompletenessScreeningRequest;
use App\Mail\PublicCorrectionRequestedMail;
use App\Models\Protocol;
use App\ProtocolStatus;
use App\ReviewRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ChairScreeningController extends Controller
{
    public function store(StoreCompletenessScreeningRequest $request, Protocol $protocol): RedirectResponse
    {
        abort_if($protocol->status === ProtocolStatus::PendingEmailVerification || ! $protocol->email_verified_at, 404);
        abort_unless($protocol->current_submission_id, 422);

        DB::transaction(function () use ($request, $protocol): void {
            $protocol->loadMissing(['currentSubmission', 'submitter']);

            $session = $protocol->currentSubmission->screeningSession()->updateOrCreate(
                ['protocol_id' => $protocol->id],
                [
                    'summary_note' => $request->string('summary_note')->trim()->toString() ?: null,
                    'screened_by' => $request->user()?->id,
                ],
            );

            foreach ($request->input('items', []) as $index => $item) {
                $session->items()->updateOrCreate(
                    [
                        'item_type' => $item['item_type'],
                        'item_key' => $item['item_key'],
                    ],
                    [
                        'protocol_id' => $protocol->id,
                        'protocol_submission_id' => $protocol->currentSubmission->id,
                        'section_key' => $item['section_key'] ?? 'general',
                        'label_snapshot' => $item['label_snapshot'],
                        'sort_order' => $index,
                        'status' => $item['status'],
                        'chair_note' => $item['chair_note'] ?? null,
                        'value_snapshot' => null,
                    ],
                );
            }

            $fromStatus = $protocol->status;

            if ($request->input('action') === 'return_for_changes') {
                $protocol->forceFill([
                    'status' => ProtocolStatus::AwaitingMissingRequirements,
                ])->save();

                $protocol->recordEvent(
                    'chair_requested_missing_requirements',
                    ProtocolStatus::AwaitingMissingRequirements,
                    $request->string('summary_note')->trim()->toString() ?: null,
                    $fromStatus,
                );

                Mail::to($protocol->submitter->email)->send(new PublicCorrectionRequestedMail(
                    protocol: $protocol,
                    trackingUrl: route('rec.tracking.show', ['trackingCode' => $protocol->submitter->tracking_code]),
                    note: $request->string('summary_note')->trim()->toString() ?: null,
                ));

                return;
            }

            [$reviewRoute, $toStatus] = $this->defaultRouteForProtocol($protocol);

            $protocol->forceFill([
                'review_route' => $reviewRoute,
                'status' => $toStatus,
            ])->save();

            $protocol->recordEvent(
                'chair_completed_completeness_screening',
                $toStatus,
                $request->string('summary_note')->trim()->toString() ?: null,
                $fromStatus,
            );
        });

        return to_route('rec.chair.protocols.show', $protocol)
            ->with('success', 'Completeness screening has been saved.');
    }

    /**
     * @return array{0: ReviewRoute, 1: ProtocolStatus}
     */
    private function defaultRouteForProtocol(Protocol $protocol): array
    {
        if (! $protocol->involves_human_participants || $protocol->is_animal_study) {
            return [ReviewRoute::Exempted, ProtocolStatus::ScreeningExemption];
        }

        $riskLevel = $protocol->currentSubmission?->payload['riskLevel'] ?? null;

        if ($riskLevel === 'more_than_minimal') {
            return [ReviewRoute::FullBoard, ProtocolStatus::QueuedFullReview];
        }

        return [ReviewRoute::Expedited, ProtocolStatus::QueuedExpeditedReview];
    }
}
