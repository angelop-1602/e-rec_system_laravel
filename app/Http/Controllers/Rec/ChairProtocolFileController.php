<?php

namespace App\Http\Controllers\Rec;

use App\Http\Controllers\Controller;
use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\ProtocolFileFolder;
use App\Services\Rec\DocumentGenerators\InitialSubmissionDocumentGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ChairProtocolFileController extends Controller
{
    public function downloadAll(Protocol $protocol, InitialSubmissionDocumentGenerator $documents): BinaryFileResponse
    {
        $this->abortUnlessChairVisible($protocol);
        $documents->ensureForCurrentSubmission($protocol);
        $protocol->loadMissing('currentSubmission');

        abort_unless($protocol->currentSubmission, 404);

        $files = $protocol->files()
            ->whereIn('folder_type', [
                ProtocolFileFolder::SubmittedFiles->value,
                ProtocolFileFolder::CasePayment->value,
            ])
            ->where(function ($query) use ($protocol): void {
                $query
                    ->where('protocol_submission_id', $protocol->currentSubmission->id)
                    ->orWhere(function ($query): void {
                        $query
                            ->whereNull('protocol_submission_id')
                            ->where('folder_type', ProtocolFileFolder::CasePayment->value);
                    });
            })
            ->orderBy('id')
            ->get()
            ->filter(fn (ProtocolFile $file): bool => Storage::disk($file->disk)->exists($file->path))
            ->values();

        abort_if($files->isEmpty(), 404);

        $zipPath = $this->createZipArchive($files);

        return response()->download($zipPath, $this->zipFilename($protocol), [
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend();
    }

    public function show(Request $request, Protocol $protocol, ProtocolFile $file): BinaryFileResponse|StreamedResponse
    {
        $this->abortUnlessChairVisible($protocol);
        abort_unless($file->protocol_id === $protocol->id, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);

        $headers = [
            'Content-Type' => $file->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('download')) {
            return Storage::disk($file->disk)->download($file->path, $file->original_name, $headers);
        }

        return response()->file(Storage::disk($file->disk)->path($file->path), [
            ...$headers,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $file->original_name,
                str($file->original_name)->ascii()->replaceMatches('/[^A-Za-z0-9._-]+/', '_')->toString() ?: 'protocol-document',
            ),
        ]);
    }

    private function abortUnlessChairVisible(Protocol $protocol): void
    {
        abort_if($protocol->status->value === 'pending_email_verification' || ! $protocol->email_verified_at, 404);
    }

    /**
     * @param  Collection<int, ProtocolFile>  $files
     */
    private function createZipArchive(Collection $files): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'rec-initial-submission-');

        abort_if($temporaryPath === false, 500);

        $zipPath = $temporaryPath.'.zip';
        abort_unless(rename($temporaryPath, $zipPath), 500);

        $zip = new ZipArchive;
        abort_unless($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);

        $usedNames = [];

        foreach ($files as $file) {
            abort_unless($zip->addFile(
                Storage::disk($file->disk)->path($file->path),
                $this->zipEntryName($file, $usedNames),
            ), 500);
        }

        abort_unless($zip->close(), 500);

        return $zipPath;
    }

    /**
     * @param  array<string, true>  $usedNames
     */
    private function zipEntryName(ProtocolFile $file, array &$usedNames): string
    {
        $filename = str($file->original_name)
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9._-]+/', '_')
            ->trim('_')
            ->toString() ?: 'protocol-document';
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $basename = $extension
            ? substr($filename, 0, -1 * (strlen($extension) + 1))
            : $filename;
        $candidate = $filename;
        $counter = 2;

        while (isset($usedNames[$candidate])) {
            $candidate = $extension
                ? "{$basename}_{$counter}.{$extension}"
                : "{$basename}_{$counter}";
            $counter++;
        }

        $usedNames[$candidate] = true;

        return $candidate;
    }

    private function zipFilename(Protocol $protocol): string
    {
        $code = str($protocol->protocol_code ?: 'protocol-'.$protocol->id)
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9._-]+/', '_')
            ->trim('_')
            ->toString() ?: 'protocol';

        return "{$code}_initial_submission_files.zip";
    }
}
