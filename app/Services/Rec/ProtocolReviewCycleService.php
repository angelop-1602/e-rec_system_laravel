<?php

namespace App\Services\Rec;

use App\Models\Protocol;
use App\Models\ProtocolReviewCycle;
use App\Models\ProtocolSubmission;
use App\Models\ProtocolVersion;
use App\ProtocolReviewCycleStatus;
use App\ReviewRoute;

class ProtocolReviewCycleService
{
    public function createForSubmission(
        Protocol $protocol,
        ProtocolSubmission $submission,
        ?ProtocolVersion $version = null,
        ProtocolReviewCycleStatus $status = ProtocolReviewCycleStatus::Submitted,
    ): ProtocolReviewCycle {
        $cycle = ProtocolReviewCycle::query()->firstOrNew([
            'protocol_submission_id' => $submission->id,
        ]);

        if (! $cycle->exists) {
            $cycle->cycle_number = ((int) $protocol->reviewCycles()->max('cycle_number')) + 1;
            $cycle->started_at = $submission->submitted_at ?: now();
            $cycle->metadata = [
                'created_from_submission_number' => $submission->submission_number,
            ];
        }

        $cycle->fill([
            'protocol_id' => $protocol->id,
            'protocol_version_id' => $version?->id ?: $submission->protocol_version_id,
            'submission_kind' => $submission->submission_kind,
            'status' => $status,
        ])->save();

        $protocol->forceFill([
            'current_review_cycle_id' => $cycle->id,
        ])->save();

        return $cycle;
    }

    public function ensureForCurrentSubmission(
        Protocol $protocol,
        ProtocolReviewCycleStatus $status = ProtocolReviewCycleStatus::Submitted,
    ): ?ProtocolReviewCycle {
        $protocol->loadMissing('currentSubmission.protocolVersion', 'currentReviewCycle');

        if (! $protocol->currentSubmission) {
            return null;
        }

        if (
            $protocol->currentReviewCycle &&
            $protocol->currentReviewCycle->protocol_submission_id === $protocol->currentSubmission->id
        ) {
            return $protocol->currentReviewCycle;
        }

        return $this->createForSubmission(
            protocol: $protocol,
            submission: $protocol->currentSubmission,
            version: $protocol->currentSubmission->protocolVersion,
            status: $status,
        );
    }

    public function markScreening(ProtocolReviewCycle $cycle): ProtocolReviewCycle
    {
        return $this->updateCycle($cycle, [
            'status' => ProtocolReviewCycleStatus::Screening,
        ]);
    }

    public function markAwaitingSubmitterAction(ProtocolReviewCycle $cycle): ProtocolReviewCycle
    {
        return $this->updateCycle($cycle, [
            'status' => ProtocolReviewCycleStatus::AwaitingSubmitterAction,
        ]);
    }

    public function markRouted(ProtocolReviewCycle $cycle, ReviewRoute $reviewRoute, ?\DateTimeInterface $dueAt = null): ProtocolReviewCycle
    {
        return $this->updateCycle($cycle, [
            'review_route' => $reviewRoute,
            'status' => ProtocolReviewCycleStatus::Routed,
            'due_at' => $dueAt,
        ]);
    }

    public function markUnderReview(ProtocolReviewCycle $cycle, ReviewRoute $reviewRoute, ?\DateTimeInterface $dueAt = null): ProtocolReviewCycle
    {
        return $this->updateCycle($cycle, [
            'review_route' => $reviewRoute,
            'status' => ProtocolReviewCycleStatus::UnderReview,
            'due_at' => $dueAt,
        ]);
    }

    public function markDecisionIssued(ProtocolReviewCycle $cycle, ?\DateTimeInterface $meetingDate = null): ProtocolReviewCycle
    {
        return $this->updateCycle($cycle, [
            'status' => ProtocolReviewCycleStatus::DecisionIssued,
            'meeting_date' => $meetingDate,
            'completed_at' => now(),
            'notification_sent_at' => now(),
            'closed_at' => now(),
        ]);
    }

    public function markArchived(ProtocolReviewCycle $cycle): ProtocolReviewCycle
    {
        return $this->updateCycle($cycle, [
            'status' => ProtocolReviewCycleStatus::Archived,
            'closed_at' => $cycle->closed_at ?: now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function updateCycle(ProtocolReviewCycle $cycle, array $attributes): ProtocolReviewCycle
    {
        $cycle->forceFill($attributes)->save();

        return $cycle;
    }
}
