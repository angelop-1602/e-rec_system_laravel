<?php

namespace App;

enum SubmissionKind: string
{
    case Initial = 'initial';
    case Resubmission = 'resubmission';
    case Amendment = 'amendment';
    case ContinuingReview = 'continuing_review';
    case ProgressReport = 'progress_report';
    case FinalReport = 'final_report';
    case ProtocolDeviation = 'protocol_deviation';
    case ProtocolViolation = 'protocol_violation';
    case ReportableEvent = 'reportable_event';
    case EarlyTermination = 'early_termination';
    case Appeal = 'appeal';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
