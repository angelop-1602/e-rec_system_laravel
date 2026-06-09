<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rec\StorePublicProtocolSubmissionRequest;
use App\Mail\PublicSubmissionTrackingMail;
use App\Models\Protocol;
use App\ProtocolStatus;
use App\Services\Rec\PublicSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicSubmissionController extends Controller
{
    public function create(): InertiaResponse
    {
        return Inertia::render('rec/submissions/create');
    }

    public function store(StorePublicProtocolSubmissionRequest $request, PublicSubmissionService $submissions): RedirectResponse
    {
        $protocol = $submissions->storePendingSubmission($request);

        return to_route('rec.submissions.pending', $protocol)
            ->with('success', 'Check the PI email address for the verification link.');
    }

    public function pending(Protocol $protocol): InertiaResponse
    {
        return Inertia::render('rec/submissions/pending', [
            'protocol' => [
                'id' => $protocol->id,
                'title' => $protocol->title,
                'status' => $protocol->status->value,
                'statusLabel' => $protocol->status->label(),
            ],
        ]);
    }

    public function verify(Protocol $protocol, PublicSubmissionService $submissions): InertiaResponse
    {
        $protocol->load('submitter');

        if ($protocol->status === ProtocolStatus::PendingEmailVerification) {
            $credentials = $submissions->verifySubmission($protocol);
            $protocol->refresh()->load('submitter');

            Mail::to($protocol->submitter->email)->send(new PublicSubmissionTrackingMail(
                protocol: $protocol,
                trackingUrl: route('rec.tracking.show', ['trackingCode' => $credentials['tracking_code']]),
                trackingCode: $credentials['tracking_code'],
                pin: $credentials['pin'],
            ));
        } else {
            $credentials = [
                'tracking_code' => $protocol->submitter->tracking_code,
                'pin' => null,
            ];
        }

        return Inertia::render('rec/submissions/verified', [
            'protocol' => [
                'id' => $protocol->id,
                'protocolCode' => $protocol->protocol_code,
                'title' => $protocol->title,
                'status' => $protocol->status->value,
                'statusLabel' => $protocol->status->label(),
            ],
            'tracking' => [
                'code' => $credentials['tracking_code'],
                'pin' => $credentials['pin'],
                'url' => $credentials['tracking_code']
                    ? route('rec.tracking.show', ['trackingCode' => $credentials['tracking_code']])
                    : null,
            ],
        ]);
    }
}
