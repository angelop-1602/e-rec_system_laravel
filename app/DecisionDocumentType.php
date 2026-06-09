<?php

namespace App;

enum DecisionDocumentType: string
{
    case CertificateOfExemption = 'certificate_of_exemption';
    case Form08AResubmission = 'form_08a_resubmission';
    case Form08BDecisionNotice = 'form_08b_decision_notice';
    case Form08CApprovalCertificate = 'form_08c_approval_certificate';
    case Form09BProgressReport = 'form_09b_progress_report';
    case Form14AFinalReport = 'form_14a_final_report';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
