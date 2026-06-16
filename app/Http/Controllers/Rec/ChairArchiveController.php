<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Models\Protocol;
use App\ProtocolStatus;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChairArchiveController extends Controller
{
    public function index(): InertiaResponse
    {
        $protocols = Protocol::query()
            ->chairVisible()
            ->where('status', ProtocolStatus::Archived->value)
            ->with(['submitter', 'currentApprovedProtocolVersion', 'submissions'])
            ->latest('archived_at')
            ->latest()
            ->get();

        return Inertia::render('rec/chair/archive', [
            'protocols' => $protocols->map(fn (Protocol $protocol): array => [
                'id' => $protocol->id,
                'protocolCode' => $protocol->protocol_code,
                'title' => $protocol->title,
                'submitterName' => $protocol->submitter?->name,
                'reviewRouteLabel' => $protocol->review_route?->label(),
                'approvedVersionNumber' => $protocol->currentApprovedProtocolVersion?->version_number,
                'submissionCount' => $protocol->submissions->count(),
                'archivedAt' => $protocol->archived_at?->toISOString(),
            ])->values(),
        ]);
    }
}
