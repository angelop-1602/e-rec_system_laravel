<?php

namespace App;

enum ProtocolStatus: string
{
    case PendingEmailVerification = 'pending_email_verification';
    case Submitted = 'submitted';
    case ScreeningCompleteness = 'screening_completeness';
    case AwaitingMissingRequirements = 'awaiting_missing_requirements';
    case ScreeningExemption = 'screening_exemption';
    case QualifiedForExemption = 'qualified_for_exemption';
    case UnqualifiedForExemption = 'unqualified_for_exemption';
    case QueuedExpeditedReview = 'queued_expedited_review';
    case QueuedFullReview = 'queued_full_review';
    case UnderReview = 'under_review';
    case RevisionsRequiredMinor = 'revisions_required_minor';
    case RevisionsRequiredMajor = 'revisions_required_major';
    case Resubmitted = 'resubmitted';
    case Approved = 'approved';
    case Disapproved = 'disapproved';
    case PostApprovalActive = 'post_approval_active';
    case Inactive = 'inactive';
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
            self::ScreeningCompleteness => 'Completeness Screening',
            self::AwaitingMissingRequirements => 'Awaiting Missing Requirements',
            self::ScreeningExemption => 'Exemption Screening',
            self::QualifiedForExemption => 'Qualified for Exemption',
            self::UnqualifiedForExemption => 'Unqualified for Exemption',
            self::QueuedExpeditedReview => 'Queued Expedited Review',
            self::QueuedFullReview => 'Queued Full Review',
            self::UnderReview => 'Under Review',
            self::RevisionsRequiredMinor => 'Minor Revisions Required',
            self::RevisionsRequiredMajor => 'Major Revisions Required',
            self::Resubmitted => 'Resubmitted',
            self::Approved => 'Approved',
            self::Disapproved => 'Disapproved',
            self::PostApprovalActive => 'Post-Approval Active',
            self::Inactive => 'Inactive',
            self::Archived => 'Archived',
        };
    }
}
