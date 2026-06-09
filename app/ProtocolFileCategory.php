<?php

namespace App;

enum ProtocolFileCategory: string
{
    case SubmissionForm = 'submission_form';
    case ProtocolDocument = 'protocol_document';
    case ConsentForm = 'consent_form';
    case SupportingDocument = 'supporting_document';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
