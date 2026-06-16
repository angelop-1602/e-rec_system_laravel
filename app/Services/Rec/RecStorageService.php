<?php

namespace App\Services\Rec;

use App\Models\Protocol;
use App\Models\ProtocolFile;
use App\Models\ProtocolSubmission;
use App\Models\ProtocolVersion;
use App\ProtocolFileFolder;
use App\SubmissionKind;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RecStorageService
{
    public const DISK = 'rec';

    private const BASE_DIRECTORY = 'rec_storage/rec_submissions';

    /**
     * @var list<string>
     */
    private const CASE_DIRECTORIES = [
        'case_files/registration',
        'case_files/payment',
        'case_files/current_approved_documents',
        'submissions',
        'archive',
    ];

    /**
     * @var list<string>
     */
    private const SUBMISSION_DIRECTORIES = [
        'submitted_files',
        'review_files',
        'decision_files',
        'released_files',
        'closed_snapshot',
    ];

    public function provisionCaseFolders(Protocol $protocol): void
    {
        foreach (self::CASE_DIRECTORIES as $directory) {
            Storage::disk(self::DISK)->makeDirectory($this->caseDirectory($protocol).'/'.$directory);
        }
    }

    public function provisionSubmissionFolders(Protocol $protocol, ProtocolSubmission $submission): void
    {
        $this->provisionCaseFolders($protocol);

        foreach (self::SUBMISSION_DIRECTORIES as $directory) {
            Storage::disk(self::DISK)->makeDirectory($this->submissionDirectory($protocol, $submission).'/'.$directory);
        }
    }

    public function storeSubmittedFile(UploadedFile $file, Protocol $protocol, ProtocolSubmission $submission, string $slotKey): string
    {
        return $this->storeSubmissionFolderFile($file, $protocol, $submission, ProtocolFileFolder::SubmittedFiles, $slotKey);
    }

    public function storeSubmissionFolderFile(
        UploadedFile $file,
        Protocol $protocol,
        ProtocolSubmission $submission,
        ProtocolFileFolder $folder,
        string $documentType,
    ): string {
        $this->provisionSubmissionFolders($protocol, $submission);
        $directory = $this->submissionDirectory($protocol, $submission).'/'.$this->submissionFolderNameForFile($folder);

        return $file->storeAs(
            $directory,
            $this->uniqueFilenameForOriginalName(
                directory: $directory,
                originalName: $file->getClientOriginalName(),
                protocol: $protocol,
                submission: $submission,
                documentType: $documentType,
                versionLabel: $this->versionLabel($submission),
            ),
            self::DISK,
        );
    }

    public function storeGeneratedSubmissionFile(
        string $contents,
        Protocol $protocol,
        ProtocolSubmission $submission,
        ProtocolFileFolder $folder,
        string $documentType,
        string $originalName,
    ): string {
        $this->provisionSubmissionFolders($protocol, $submission);
        $directory = $this->submissionDirectory($protocol, $submission).'/'.$this->submissionFolderNameForFile($folder);
        $path = $directory.'/'.$this->uniqueFilenameForOriginalName(
            directory: $directory,
            originalName: $originalName,
            protocol: $protocol,
            submission: $submission,
            documentType: $documentType,
            versionLabel: $this->versionLabel($submission),
        );

        Storage::disk(self::DISK)->put($path, $contents);

        return $path;
    }

    public function storeCaseFile(UploadedFile $file, Protocol $protocol, string $caseSubdirectory, string $slotKey): string
    {
        $this->provisionCaseFolders($protocol);

        $directory = $this->caseDirectory($protocol).'/'.trim($caseSubdirectory, '/');

        return $file->storeAs(
            $directory,
            $this->uniqueFilenameForOriginalName(
                directory: $directory,
                originalName: $file->getClientOriginalName(),
                protocol: $protocol,
                submission: null,
                documentType: $slotKey,
                versionLabel: null,
            ),
            self::DISK,
        );
    }

    public function copyToCurrentApprovedDocuments(ProtocolFile $file, ProtocolVersion $version): string
    {
        $file->loadMissing('protocol', 'submission');
        $this->provisionCaseFolders($file->protocol);

        $directory = $this->caseDirectory($file->protocol).'/case_files/current_approved_documents';
        $destination = $directory.'/'.$this->uniqueFilenameForOriginalName(
            directory: $directory,
            originalName: $file->original_name,
            protocol: $file->protocol,
            submission: $file->submission,
            documentType: $file->document_type ?: $file->slot_key ?: 'approved_document',
            versionLabel: $version->label(),
        );

        Storage::disk(self::DISK)->copy($file->path, $destination);

        return $destination;
    }

    public function caseDirectory(Protocol $protocol): string
    {
        $date = $protocol->created_at ?? $protocol->submitted_at ?? now();

        return implode('/', [
            self::BASE_DIRECTORY,
            $date->format('Y'),
            $date->format('m_F'),
            $this->protocolCode($protocol),
        ]);
    }

    public function submissionDirectory(Protocol $protocol, ProtocolSubmission $submission): string
    {
        return $this->caseDirectory($protocol).'/submissions/'.$this->submissionFolderName($submission);
    }

    private function submissionFolderName(ProtocolSubmission $submission): string
    {
        $date = $submission->submitted_at ?? $submission->created_at ?? now();

        return 'SUB_'
            .str_pad((string) $submission->submission_number, 3, '0', STR_PAD_LEFT)
            .'_'.$this->submissionKindLabel($submission->submission_kind)
            .'_'.$date->format('Y-m-d');
    }

    private function submissionKindLabel(SubmissionKind|string $submissionKind): string
    {
        $value = $submissionKind instanceof SubmissionKind ? $submissionKind->value : $submissionKind;

        return match ($value) {
            SubmissionKind::Initial->value => 'INITIAL',
            SubmissionKind::Resubmission->value => 'RESUBMISSION',
            SubmissionKind::Amendment->value => 'AMENDMENT',
            SubmissionKind::ContinuingReview->value => 'CONTINUING_REVIEW',
            SubmissionKind::ProgressReport->value => 'PROGRESS_REPORT',
            SubmissionKind::FinalReport->value => 'FINAL_REPORT',
            SubmissionKind::ProtocolDeviation->value => 'PROTOCOL_DEVIATION',
            SubmissionKind::ProtocolViolation->value => 'PROTOCOL_VIOLATION',
            SubmissionKind::ReportableEvent->value => 'RNE',
            SubmissionKind::EarlyTermination->value => 'EARLY_TERMINATION',
            SubmissionKind::Appeal->value => 'APPEAL',
            default => Str::of($value)->upper()->replace('-', '_')->replace(' ', '_')->toString(),
        };
    }

    private function protocolCode(Protocol $protocol): string
    {
        if ($protocol->protocol_code) {
            return $protocol->protocol_code;
        }

        return 'PENDING_PROTOCOL_'.$protocol->getKey();
    }

    private function submissionFolderNameForFile(ProtocolFileFolder $folder): string
    {
        return match ($folder) {
            ProtocolFileFolder::SubmittedFiles => 'submitted_files',
            ProtocolFileFolder::ReviewFiles => 'review_files',
            ProtocolFileFolder::DecisionFiles => 'decision_files',
            ProtocolFileFolder::ReleasedFiles => 'released_files',
            ProtocolFileFolder::ClosedSnapshot => 'closed_snapshot',
            default => throw new \InvalidArgumentException('The selected folder is not a submission folder.'),
        };
    }

    private function uniqueFilenameForOriginalName(
        string $directory,
        string $originalName,
        Protocol $protocol,
        ?ProtocolSubmission $submission,
        string $documentType,
        ?string $versionLabel,
    ): string {
        $baseName = $this->versionedBaseName($protocol, $submission, $documentType, $versionLabel);
        $extension = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'bin';
        $filename = $baseName.'.'.$extension;
        $counter = 2;

        while (Storage::disk(self::DISK)->exists($directory.'/'.$filename)) {
            $filename = $baseName.'_'.str_pad((string) $counter, 2, '0', STR_PAD_LEFT).'.'.$extension;
            $counter++;
        }

        return $filename;
    }

    private function versionedBaseName(Protocol $protocol, ?ProtocolSubmission $submission, string $documentType, ?string $versionLabel): string
    {
        $parts = [
            $this->protocolCode($protocol),
            $submission ? 'SUB'.str_pad((string) $submission->submission_number, 3, '0', STR_PAD_LEFT) : 'CASE',
            $this->documentTypeCode($documentType),
            $versionLabel,
        ];

        return Str::of(collect($parts)->filter()->implode('_'))
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9._-]+/', '_')
            ->trim('._-')
            ->limit(160, '')
            ->toString();
    }

    private function documentTypeCode(string $documentType): string
    {
        return match ($documentType) {
            'form07aProtocolReviewApplication' => 'FORM_07A_PROTOCOL_REVIEW_APPLICATION',
            'endorsementLetter' => 'ENDORSEMENT',
            'researchProposal' => 'STUDY_PROTOCOL',
            'abstract' => 'ABSTRACT',
            'technicalReviewApproval' => 'TECHNICAL_REVIEW_APPROVAL',
            'proposalDefenseMinutes' => 'MINUTES_DEFENSE',
            'curriculumVitae' => 'CV',
            'informedConsentForm' => 'ICF',
            'proofOfPayment' => 'PAYMENT',
            'questionnaire' => 'QUESTIONNAIRE',
            'dataCollectionForms' => 'DATA_COLLECTION_FORMS',
            'productBrochure' => 'PRODUCT_BROCHURE',
            'philippineFdaAuthorization' => 'PHILIPPINE_FDA_AUTHORIZATION',
            'permitForSpecialPopulation' => 'SPECIAL_POPULATION_PERMIT',
            'otherSupportingDocument' => 'OTHER_SUPPORTING_DOCUMENT',
            default => Str::of($documentType)
                ->headline()
                ->upper()
                ->replaceMatches('/[^A-Z0-9]+/', '_')
                ->trim('_')
                ->toString() ?: 'DOCUMENT',
        };
    }

    private function versionLabel(ProtocolSubmission $submission): string
    {
        return 'V'.($submission->protocol_version_number ?: 1);
    }
}
