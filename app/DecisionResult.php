<?php

namespace App;

enum DecisionResult: string
{
    case QualifiedForExemption = 'qualified_for_exemption';
    case UnqualifiedForExemption = 'unqualified_for_exemption';
    case Approved = 'approved';
    case MinorModificationsRequired = 'minor_modifications_required';
    case MajorModificationsRequired = 'major_modifications_required';
    case Disapproved = 'disapproved';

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
            self::QualifiedForExemption => 'Qualified for Exemption',
            self::UnqualifiedForExemption => 'Unqualified for Exemption',
            self::Approved => 'Approved',
            self::MinorModificationsRequired => 'Minor Modifications Required',
            self::MajorModificationsRequired => 'Major Modifications Required',
            self::Disapproved => 'Disapproved',
        };
    }
}
