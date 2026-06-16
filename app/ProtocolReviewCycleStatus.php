<?php

namespace App;

enum ProtocolReviewCycleStatus: string
{
    case PendingEmailVerification = 'pending_email_verification';
    case Submitted = 'submitted';
    case Screening = 'screening';
    case AwaitingSubmitterAction = 'awaiting_submitter_action';
    case Routed = 'routed';
    case UnderReview = 'under_review';
    case DecisionIssued = 'decision_issued';
    case Closed = 'closed';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingEmailVerification => 'Pending Email Verification',
            self::Submitted => 'Submitted',
            self::Screening => 'Screening',
            self::AwaitingSubmitterAction => 'Awaiting Submitter Action',
            self::Routed => 'Routed',
            self::UnderReview => 'Under Review',
            self::DecisionIssued => 'Decision Issued',
            self::Closed => 'Closed',
            self::Archived => 'Archived',
        };
    }
}
