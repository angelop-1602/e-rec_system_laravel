<?php

namespace App\Services\Rec;

use App\DecisionResult;
use App\Models\Protocol;
use App\Models\ProtocolSubmission;
use App\Models\ProtocolVersion;
use App\ProtocolFileFolder;
use App\ProtocolStatus;
use App\ProtocolSubmissionStatus;
use App\ProtocolVersionStatus;
use Illuminate\Support\Facades\Storage;

class ProtocolVersionService
{
    public function __construct(
        public RecStorageService $storage,
    ) {}

    public function createInitialVersion(Protocol $protocol, ProtocolSubmission $submission): ProtocolVersion
    {
        return $this->createVersion(
            protocol: $protocol,
            submission: $submission,
            versionNumber: 1,
            previousVersion: null,
        );
    }

    public function attachVersionForNewSubmission(
        Protocol $protocol,
        ProtocolSubmission $submission,
        bool $incrementVersion,
    ): ProtocolVersion {
        $protocol->loadMissing('currentProtocolVersion', 'currentSubmission');
        $previousVersion = $protocol->currentProtocolVersion;
        $versionNumber = $incrementVersion
            ? ((int) ($protocol->protocolVersions()->max('version_number') ?: 0)) + 1
            : (int) ($previousVersion?->version_number ?: $protocol->currentSubmission?->protocol_version_number ?: 1);

        if (! $incrementVersion && $previousVersion) {
            $submission->forceFill([
                'protocol_version_id' => $previousVersion->id,
                'protocol_version_number' => $previousVersion->version_number,
            ])->save();

            return $previousVersion;
        }

        return $this->createVersion(
            protocol: $protocol,
            submission: $submission,
            versionNumber: $versionNumber,
            previousVersion: $previousVersion,
        );
    }

    public function decisionRequiresNewVersion(DecisionResult $decisionResult): bool
    {
        return in_array($decisionResult, [
            DecisionResult::MinorModificationsRequired,
            DecisionResult::MajorModificationsRequired,
        ], true);
    }

    public function statusRequiresNewVersion(ProtocolStatus $status): bool
    {
        return in_array($status, [
            ProtocolStatus::RevisionsRequiredMinor,
            ProtocolStatus::RevisionsRequiredMajor,
        ], true);
    }

    public function closeCurrentSubmissionForDecision(Protocol $protocol, DecisionResult $decisionResult): void
    {
        $protocol->loadMissing('currentSubmission.protocolVersion');

        if ($protocol->currentSubmission) {
            $protocol->currentSubmission->forceFill([
                'status' => ProtocolSubmissionStatus::Closed,
                'closed_at' => now(),
            ])->save();
        }

        if ($this->decisionApprovesCurrentVersion($decisionResult)) {
            $this->approveCurrentVersion($protocol);
        }
    }

    public function decisionApprovesCurrentVersion(DecisionResult $decisionResult): bool
    {
        return in_array($decisionResult, [
            DecisionResult::Approved,
            DecisionResult::QualifiedForExemption,
        ], true);
    }

    private function createVersion(
        Protocol $protocol,
        ProtocolSubmission $submission,
        int $versionNumber,
        ?ProtocolVersion $previousVersion,
    ): ProtocolVersion {
        $version = $protocol->protocolVersions()->create([
            'protocol_submission_id' => $submission->id,
            'version_number' => $versionNumber,
            'previous_protocol_version_id' => $previousVersion?->id,
            'status' => ProtocolVersionStatus::Pending,
            'metadata' => [
                'created_from_submission_kind' => $submission->submission_kind->value,
                'created_from_submission_number' => $submission->submission_number,
            ],
        ]);

        if ($previousVersion) {
            $previousVersion->forceFill([
                'next_protocol_version_id' => $version->id,
            ])->save();
        }

        $submission->forceFill([
            'protocol_version_id' => $version->id,
            'protocol_version_number' => $version->version_number,
        ])->save();

        $protocol->forceFill([
            'current_protocol_version_id' => $version->id,
        ])->save();

        return $version;
    }

    private function approveCurrentVersion(Protocol $protocol): void
    {
        $protocol->loadMissing('currentProtocolVersion', 'currentApprovedProtocolVersion');
        $version = $protocol->currentProtocolVersion;

        if (! $version) {
            return;
        }

        if (
            $protocol->currentApprovedProtocolVersion &&
            $protocol->currentApprovedProtocolVersion->isNot($version)
        ) {
            $protocol->currentApprovedProtocolVersion->forceFill([
                'status' => ProtocolVersionStatus::Superseded,
            ])->save();
        }

        $version->forceFill([
            'status' => ProtocolVersionStatus::Approved,
            'approved_at' => now(),
        ])->save();

        $protocol->forceFill([
            'current_approved_protocol_version_id' => $version->id,
        ])->save();

        $this->refreshCurrentApprovedDocuments($protocol, $version);
    }

    private function refreshCurrentApprovedDocuments(Protocol $protocol, ProtocolVersion $version): void
    {
        $oldCurrentApprovedFiles = $protocol->files()
            ->where('folder_type', ProtocolFileFolder::CurrentApprovedDocuments->value)
            ->get();

        foreach ($oldCurrentApprovedFiles as $file) {
            Storage::disk(RecStorageService::DISK)->delete($file->path);
            $file->delete();
        }

        $approvedSourceFiles = $protocol->files()
            ->where('protocol_version_id', $version->id)
            ->whereIn('folder_type', [
                ProtocolFileFolder::SubmittedFiles->value,
                ProtocolFileFolder::ReleasedFiles->value,
            ])
            ->whereIn('category', [
                'protocol_document',
                'consent_form',
            ])
            ->get();

        foreach ($approvedSourceFiles as $sourceFile) {
            $copiedPath = $this->storage->copyToCurrentApprovedDocuments($sourceFile, $version);

            $sourceFile->replicate([
                'path',
                'folder_type',
                'protocol_submission_id',
                'protocol_review_cycle_id',
                'created_at',
                'updated_at',
            ])->forceFill([
                'protocol_submission_id' => null,
                'protocol_review_cycle_id' => null,
                'protocol_version_id' => $version->id,
                'path' => $copiedPath,
                'folder_type' => ProtocolFileFolder::CurrentApprovedDocuments,
            ])->save();
        }
    }
}
