<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Models\ReviewAssignment;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ReviewerDashboardController extends Controller
{
    public function index(): InertiaResponse
    {
        $assignments = ReviewAssignment::query()
            ->with(['protocol.submitter'])
            ->where('reviewer_id', auth()->id())
            ->latest()
            ->get();

        return Inertia::render('rec/reviewer/index', [
            'assignments' => $assignments->map(fn (ReviewAssignment $assignment): array => $this->assignmentPayload($assignment))->values(),
        ]);
    }

    public function show(ReviewAssignment $assignment): InertiaResponse
    {
        abort_unless($assignment->reviewer_id === auth()->id(), 403);

        $assignment->load(['protocol.submitter', 'protocol.currentSubmission.files', 'protocol.files', 'submissions.issues']);

        return Inertia::render('rec/reviewer/show', [
            'assignment' => [
                ...$this->assignmentPayload($assignment),
                'payload' => $assignment->protocol->currentSubmission?->payload ?? [],
                'files' => $assignment->protocol->files->map(fn ($file): array => [
                    'id' => $file->id,
                    'originalName' => $file->original_name,
                    'category' => $file->category->value,
                    'slotKey' => $file->slot_key,
                ])->values(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentPayload(ReviewAssignment $assignment): array
    {
        return [
            'id' => $assignment->id,
            'protocolId' => $assignment->protocol_id,
            'protocolCode' => $assignment->protocol->protocol_code,
            'title' => $assignment->protocol->title,
            'submitterName' => $assignment->protocol->submitter->name,
            'reviewRoute' => $assignment->review_route->value,
            'reviewRouteLabel' => $assignment->review_route->label(),
            'reviewKind' => $assignment->review_kind->value,
            'status' => $assignment->status->value,
            'dueAt' => $assignment->due_at?->toISOString(),
        ];
    }
}
