<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StoreReviewSubmissionRequest;
use App\Models\ReviewAssignment;
use App\ReviewAssignmentStatus;
use App\Services\Rec\ProtocolReviewCycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ReviewerAssignmentController extends Controller
{
    public function store(StoreReviewSubmissionRequest $request, ReviewAssignment $assignment, ProtocolReviewCycleService $reviewCycles): RedirectResponse
    {
        abort_unless($assignment->reviewer_id === $request->user()?->id, 403);

        DB::transaction(function () use ($request, $assignment, $reviewCycles): void {
            $assignment->loadMissing('protocol.currentSubmission.protocolVersion', 'reviewCycle');
            $cycle = $assignment->reviewCycle ?: $reviewCycles->ensureForCurrentSubmission($assignment->protocol);

            if ($cycle && ! $assignment->protocol_review_cycle_id) {
                $assignment->forceFill([
                    'protocol_review_cycle_id' => $cycle->id,
                ])->save();
            }

            $submission = $assignment->submissions()->create([
                'protocol_review_cycle_id' => $cycle?->id,
                'protocol_id' => $assignment->protocol_id,
                'reviewer_id' => $assignment->reviewer_id,
                'recommendation' => $request->string('recommendation')->toString(),
                'payload' => $request->input('payload', []),
                'is_final' => $request->boolean('is_final'),
                'submitted_at' => now(),
            ]);

            foreach ($request->input('issues', []) as $index => $issue) {
                $submission->issues()->create([
                    'issue' => $issue['issue'],
                    'evidence' => $issue['evidence'] ?? '',
                    'required_action' => $issue['required_action'] ?? '',
                    'sort_order' => $index,
                ]);
            }

            $assignment->forceFill([
                'status' => $request->boolean('is_final') ? ReviewAssignmentStatus::Submitted : ReviewAssignmentStatus::InProgress,
                'submitted_at' => $request->boolean('is_final') ? now() : null,
            ])->save();
        });

        return to_route('rec.reviewer.assignments.show', $assignment)
            ->with('success', 'Review submission has been saved.');
    }
}
