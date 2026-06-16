<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StoreReviewAssignmentRequest;
use App\Models\Protocol;
use App\ProtocolStatus;
use App\ReviewAssignmentStatus;
use App\ReviewKind;
use App\ReviewRoute;
use App\Services\Rec\ProtocolReviewCycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ChairRoutingController extends Controller
{
    public function store(StoreReviewAssignmentRequest $request, Protocol $protocol, ProtocolReviewCycleService $reviewCycles): RedirectResponse
    {
        abort_if($protocol->status === ProtocolStatus::PendingEmailVerification || ! $protocol->email_verified_at, 404);

        DB::transaction(function () use ($request, $protocol, $reviewCycles): void {
            $reviewRoute = ReviewRoute::from($request->string('review_route')->toString());
            $reviewKind = $request->filled('review_kind')
                ? ReviewKind::from($request->string('review_kind')->toString())
                : $this->defaultReviewKind($protocol, $reviewRoute);
            $fromStatus = $protocol->status;
            $dueAt = $request->date('due_at');
            $cycle = $reviewCycles->ensureForCurrentSubmission($protocol);

            $protocol->forceFill([
                'review_route' => $reviewRoute,
                'status' => ProtocolStatus::UnderReview,
            ])->save();

            if ($cycle) {
                $reviewCycles->markUnderReview($cycle, $reviewRoute, $dueAt);
            }

            foreach ($request->input('reviewer_ids') as $reviewerId) {
                $protocol->reviewAssignments()->updateOrCreate(
                    array_filter([
                        'protocol_review_cycle_id' => $cycle?->id,
                        'reviewer_id' => $reviewerId,
                    ], fn (mixed $value): bool => $value !== null),
                    [
                        'protocol_review_cycle_id' => $cycle?->id,
                        'assigned_by' => $request->user()?->id,
                        'review_route' => $reviewRoute,
                        'review_kind' => $reviewKind,
                        'status' => ReviewAssignmentStatus::Assigned,
                        'due_at' => $dueAt,
                    ],
                );
            }

            $protocol->recordEvent('chair_routed_for_review', ProtocolStatus::UnderReview, fromStatus: $fromStatus);
        });

        return to_route('rec.chair.protocols.show', $protocol)
            ->with('success', 'Reviewer assignments have been saved.');
    }

    private function defaultReviewKind(Protocol $protocol, ReviewRoute $reviewRoute): ReviewKind
    {
        if ($reviewRoute === ReviewRoute::Exempted) {
            return $protocol->is_animal_study ? ReviewKind::Form06BIacuc : ReviewKind::Form04A;
        }

        return ReviewKind::Form06BHuman;
    }
}
