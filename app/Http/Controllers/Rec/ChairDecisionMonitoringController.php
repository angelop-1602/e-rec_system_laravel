<?php

namespace App\Http\Controllers\Rec;

use App\DecisionResult;
use App\Http\Controllers\Controller;
use App\Models\Decision;
use App\Models\Protocol;
use App\ProtocolStatus;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChairDecisionMonitoringController extends Controller
{
    public function index(): InertiaResponse
    {
        $decisions = Decision::query()
            ->with(['protocol.submitter'])
            ->whereHas('protocol', fn (Builder $query) => $query->chairVisible())
            ->latest('decision_date')
            ->latest()
            ->get();

        $pendingProtocols = Protocol::query()
            ->chairVisible()
            ->whereIn('status', [
                ProtocolStatus::ScreeningExemption->value,
                ProtocolStatus::UnderReview->value,
            ])
            ->with(['submitter', 'reviewAssignments'])
            ->latest()
            ->get();

        return Inertia::render('rec/chair/decisions', [
            'summary' => $this->summary(),
            'pendingProtocols' => $pendingProtocols->map(fn (Protocol $protocol): array => $this->protocolPayload($protocol))->values(),
            'decisions' => $decisions->map(fn (Decision $decision): array => $this->decisionPayload($decision))->values(),
        ]);
    }

    /**
     * @return list<array{key: string, label: string, count: int}>
     */
    private function summary(): array
    {
        return collect(DecisionResult::cases())->map(fn (DecisionResult $result): array => [
            'key' => $result->value,
            'label' => $result->label(),
            'count' => Decision::query()
                ->whereHas('protocol', fn (Builder $query) => $query->chairVisible())
                ->where('decision_result', $result->value)
                ->count(),
        ])->values()->all();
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
            'statusLabel' => $protocol->status->label(),
            'reviewRouteLabel' => $protocol->review_route?->label(),
            'submitterName' => $protocol->submitter?->name,
            'assignmentCount' => $protocol->reviewAssignments->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decisionPayload(Decision $decision): array
    {
        return [
            'id' => $decision->id,
            'protocolId' => $decision->protocol_id,
            'protocolCode' => $decision->protocol->protocol_code,
            'title' => $decision->protocol->title,
            'submitterName' => $decision->protocol->submitter?->name,
            'reviewRouteLabel' => $decision->review_route->label(),
            'result' => $decision->decision_result->value,
            'resultLabel' => $decision->decision_result->label(),
            'decisionDate' => $decision->decision_date?->toDateString(),
            'issuedAt' => $decision->issued_at?->toISOString(),
        ];
    }
}
