<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StoreReviewAssignmentRequest;
use App\Models\Protocol;
use App\ProtocolStatus;
use App\ReviewAssignmentStatus;
use App\ReviewKind;
use App\ReviewRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ChairRoutingController extends Controller
{
    public function store(StoreReviewAssignmentRequest $request, Protocol $protocol): RedirectResponse
    {
        abort_if($protocol->status === ProtocolStatus::PendingEmailVerification || ! $protocol->email_verified_at, 404);

        DB::transaction(function () use ($request, $protocol): void {
            $reviewRoute = ReviewRoute::from($request->string('review_route')->toString());
            $reviewKind = $request->filled('review_kind')
                ? ReviewKind::from($request->string('review_kind')->toString())
                : $this->defaultReviewKind($protocol, $reviewRoute);
            $fromStatus = $protocol->status;

            $protocol->forceFill([
                'review_route' => $reviewRoute,
                'status' => ProtocolStatus::UnderReview,
            ])->save();

            foreach ($request->input('reviewer_ids') as $reviewerId) {
                $protocol->reviewAssignments()->updateOrCreate(
                    ['reviewer_id' => $reviewerId],
                    [
                        'assigned_by' => $request->user()?->id,
                        'review_route' => $reviewRoute,
                        'review_kind' => $reviewKind,
                        'status' => ReviewAssignmentStatus::Assigned,
                        'due_at' => $request->date('due_at'),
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
