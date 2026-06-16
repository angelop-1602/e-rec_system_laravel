<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Models\Protocol;
use App\Models\ReviewAssignment;
use App\ProtocolStatus;
use App\ReviewAssignmentStatus;
use App\ReviewRoute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChairDashboardController extends Controller
{
    public function index(): InertiaResponse
    {
        return Inertia::render('rec/chair/dashboard', [
            'overview' => $this->overview(),
            'workflowBuckets' => $this->workflowBuckets(),
            'routeBuckets' => $this->routeBuckets(),
            'reviewWorkload' => $this->reviewWorkload(),
            'actionItems' => $this->actionItems(),
            'recentProtocols' => $this->recentProtocols(),
        ]);
    }

    /**
     * @return list<array{label: string, value: int, description: string}>
     */
    private function overview(): array
    {
        return [
            [
                'label' => 'Active Protocols',
                'value' => $this->protocols()->where('status', '!=', ProtocolStatus::Archived->value)->count(),
                'description' => 'Verified REC cases not archived',
            ],
            [
                'label' => 'For Screening',
                'value' => $this->countProtocols([
                    ProtocolStatus::Submitted,
                    ProtocolStatus::Resubmitted,
                    ProtocolStatus::ScreeningCompleteness,
                ]),
                'description' => 'Needs chair completeness action',
            ],
            [
                'label' => 'Under Review',
                'value' => $this->countProtocols([
                    ProtocolStatus::QueuedExpeditedReview,
                    ProtocolStatus::QueuedFullReview,
                    ProtocolStatus::UnderReview,
                ]),
                'description' => 'Routed or assigned for review',
            ],
            [
                'label' => 'Awaiting Submitter',
                'value' => $this->countProtocols([
                    ProtocolStatus::AwaitingMissingRequirements,
                    ProtocolStatus::RevisionsRequiredMinor,
                    ProtocolStatus::RevisionsRequiredMajor,
                ]),
                'description' => 'Returned to the proponent',
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, count: int}>
     */
    private function workflowBuckets(): array
    {
        return [
            [
                'key' => 'screening',
                'label' => 'Screening',
                'count' => $this->countProtocols([
                    ProtocolStatus::Submitted,
                    ProtocolStatus::Resubmitted,
                    ProtocolStatus::ScreeningCompleteness,
                    ProtocolStatus::ScreeningExemption,
                ]),
            ],
            [
                'key' => 'review',
                'label' => 'Review',
                'count' => $this->countProtocols([
                    ProtocolStatus::QueuedExpeditedReview,
                    ProtocolStatus::QueuedFullReview,
                    ProtocolStatus::UnderReview,
                ]),
            ],
            [
                'key' => 'submitter_action',
                'label' => 'Submitter Action',
                'count' => $this->countProtocols([
                    ProtocolStatus::AwaitingMissingRequirements,
                    ProtocolStatus::RevisionsRequiredMinor,
                    ProtocolStatus::RevisionsRequiredMajor,
                ]),
            ],
            [
                'key' => 'decision',
                'label' => 'Decision Issued',
                'count' => $this->countProtocols([
                    ProtocolStatus::QualifiedForExemption,
                    ProtocolStatus::UnqualifiedForExemption,
                    ProtocolStatus::Approved,
                    ProtocolStatus::Disapproved,
                    ProtocolStatus::PostApprovalActive,
                    ProtocolStatus::Inactive,
                ]),
            ],
            [
                'key' => 'archive',
                'label' => 'Archived',
                'count' => $this->countProtocols([ProtocolStatus::Archived]),
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, count: int}>
     */
    private function routeBuckets(): array
    {
        $routes = collect(ReviewRoute::cases())->map(fn (ReviewRoute $route): array => [
            'key' => $route->value,
            'label' => $route->label(),
            'count' => $this->protocols()->where('review_route', $route->value)->count(),
        ]);

        return $routes->push([
            'key' => 'unrouted',
            'label' => 'Unrouted',
            'count' => $this->protocols()->whereNull('review_route')->count(),
        ])->values()->all();
    }

    /**
     * @return list<array{key: string, label: string, count: int}>
     */
    private function reviewWorkload(): array
    {
        $statusRows = collect(ReviewAssignmentStatus::cases())->map(fn (ReviewAssignmentStatus $status): array => [
            'key' => $status->value,
            'label' => $this->labelToken($status->value),
            'count' => $this->assignments()->where('status', $status->value)->count(),
        ]);

        return $statusRows->push([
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
     * @return list<array{label: string, count: int, href: string}>
     */
    private function actionItems(): array
    {
        return [
            [
                'label' => 'Open completeness screening',
                'count' => $this->countProtocols([
                    ProtocolStatus::Submitted,
                    ProtocolStatus::Resubmitted,
                    ProtocolStatus::ScreeningCompleteness,
                ]),
                'href' => route('rec.chair.protocols.index', absolute: false),
            ],
            [
                'label' => 'Protocols waiting for reviewer assignment',
                'count' => $this->countProtocols([
                    ProtocolStatus::ScreeningExemption,
                    ProtocolStatus::QueuedExpeditedReview,
                    ProtocolStatus::QueuedFullReview,
                ]),
                'href' => route('rec.chair.protocols.index', absolute: false),
            ],
            [
                'label' => 'Reviewer assignments past due',
                'count' => $this->assignments()
                    ->whereIn('status', [
                        ReviewAssignmentStatus::Assigned->value,
                        ReviewAssignmentStatus::InProgress->value,
                    ])
                    ->whereNotNull('due_at')
                    ->where('due_at', '<', now())
                    ->count(),
                'href' => route('rec.chair.reviews.index', absolute: false),
            ],
            [
                'label' => 'Protocols ready for decision review',
                'count' => $this->countProtocols([ProtocolStatus::UnderReview]),
                'href' => route('rec.chair.decisions.index', absolute: false),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentProtocols(): array
    {
        return $this->protocols()
            ->with(['submitter', 'reviewAssignments', 'decisions'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Protocol $protocol): array => [
                'id' => $protocol->id,
                'protocolCode' => $protocol->protocol_code,
                'title' => $protocol->title,
                'statusLabel' => $protocol->status->label(),
                'reviewRouteLabel' => $protocol->review_route?->label(),
                'submitterName' => $protocol->submitter?->name,
                'submittedAt' => $protocol->submitted_at?->toISOString(),
                'assignmentCount' => $protocol->reviewAssignments->count(),
                'decisionCount' => $protocol->decisions->count(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<ProtocolStatus>  $statuses
     */
    private function countProtocols(array $statuses): int
    {
        return $this->protocols()
            ->whereIn('status', array_map(fn (ProtocolStatus $status): string => $status->value, $statuses))
            ->count();
    }

    /**
     * @return Builder<Protocol>
     */
    private function protocols(): Builder
    {
        return Protocol::query()->chairVisible();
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
