<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Models\ReviewAssignment;
use App\ReviewAssignmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChairReviewMonitoringController extends Controller
{
    public function index(): InertiaResponse
    {
        $assignments = ReviewAssignment::query()
            ->with(['protocol.submitter', 'reviewer'])
            ->whereHas('protocol', fn (Builder $query) => $query->chairVisible())
            ->latest()
            ->get();

        return Inertia::render('rec/chair/reviews', [
            'summary' => $this->summary(),
            'assignments' => $assignments->map(fn (ReviewAssignment $assignment): array => $this->assignmentPayload($assignment))->values(),
        ]);
    }

    /**
     * @return list<array{key: string, label: string, count: int}>
     */
    private function summary(): array
    {
        return collect(ReviewAssignmentStatus::cases())->map(fn (ReviewAssignmentStatus $status): array => [
            'key' => $status->value,
            'label' => $this->labelToken($status->value),
            'count' => $this->assignments()->where('status', $status->value)->count(),
        ])->push([
            'key' => 'overdue',
            'label' => 'Overdue',
            'count' => $this->assignments()
                ->whereIn('status', [
                    ReviewAssignmentStatus::Assigned->value,
                    ReviewAssignmentStatus::InProgress->value,
                ])
                ->whereNotNull('due_at')
                ->where('due_at', '<', now())
                ->count(),
        ])->values()->all();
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
            'submitterName' => $assignment->protocol->submitter?->name,
            'reviewerName' => $assignment->reviewer->name,
            'reviewerEmail' => $assignment->reviewer->email,
            'reviewRouteLabel' => $assignment->review_route->label(),
            'reviewKind' => $this->labelToken($assignment->review_kind->value),
            'status' => $assignment->status->value,
            'statusLabel' => $this->labelToken($assignment->status->value),
            'dueAt' => $assignment->due_at?->toISOString(),
            'submittedAt' => $assignment->submitted_at?->toISOString(),
            'isOverdue' => $assignment->due_at
                && $assignment->due_at->isPast()
                && in_array($assignment->status, [
                    ReviewAssignmentStatus::Assigned,
                    ReviewAssignmentStatus::InProgress,
                ], true),
        ];
    }

    /**
     * @return Builder<ReviewAssignment>
     */
    private function assignments(): Builder
    {
        return ReviewAssignment::query()
            ->whereHas('protocol', fn (Builder $query) => $query->chairVisible());
    }

    private function labelToken(string $value): string
    {
        return Str::of($value)->replace('_', ' ')->title()->toString();
    }
}
