<?php

namespace App;

enum ProtocolFileFolder: string
{
    case CaseRegistration = 'case_registration';
    case CasePayment = 'case_payment';
    case CurrentApprovedDocuments = 'current_approved_documents';
    case SubmittedFiles = 'submitted_files';
    case ReviewFiles = 'review_files';
    case DecisionFiles = 'decision_files';
    case ReleasedFiles = 'released_files';
    case ClosedSnapshot = 'closed_snapshot';
    case Archive = 'archive';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
