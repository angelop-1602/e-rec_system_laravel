<?php

namespace App\Services\Rec\DocumentGenerators;

use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\ProtocolSubmission;
use App\Services\Rec\RecStorageService;
use App\SubmissionKind;

class InitialSubmissionDocumentGenerator
{
    public function __construct(
        private readonly Form07aApplicationFormGenerator $form07a,
    ) {}

    public function ensureForCurrentSubmission(Protocol $protocol): void
    {
        $protocol->loadMissing('currentSubmission');

        if (! $protocol->currentSubmission) {
            return;
        }

        $this->ensureForSubmission($protocol, $protocol->currentSubmission);
    }

    public function ensureForSubmission(Protocol $protocol, ProtocolSubmission $submission): void
    {
        if ($submission->submission_kind !== SubmissionKind::Initial) {
            return;
        }

        $payload = is_array($submission->payload) ? $submission->payload : [];
        $file = $this->form07a->generate($protocol, $submission, $payload);

        $this->syncPayloadFileMetadata($submission, $file);
    }

    private function syncPayloadFileMetadata(ProtocolSubmission $submission, ProtocolFile $file): void
    {
        $payload = is_array($submission->payload) ? $submission->payload : [];
        $metadataPath = 'documentChecklist.slots.'.Form07aApplicationFormGenerator::SLOT_KEY;
        $existingFileId = data_get($payload, $metadataPath.'.fileId');
        $existingPath = data_get($payload, $metadataPath.'.storagePath');

        if ((string) $existingFileId === (string) $file->id && $existingPath === $file->path) {
            return;
        }

        data_set($payload, $metadataPath, $this->generatedDocumentPayload($file));

        $submission->forceFill(['payload' => $payload])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function generatedDocumentPayload(ProtocolFile $file): array
    {
        return [
            'category' => $file->category->value,
            'fileId' => (string) $file->id,
            'mimeType' => $file->mime_type,
            'originalName' => $file->original_name,
            'slotKey' => $file->slot_key,
            'status' => $file->status->value,
            'storageBucket' => RecStorageService::DISK,
            'storagePath' => $file->path,
            'uploadedAt' => ($file->created_at ?? now())->toISOString(),
        ];
    }
}
