<?php

namespace App;

enum ReviewKind: string
{
    case Form04A = 'form_04a';
    case Form06BHuman = 'form_06b_human';
    case Form06BIacuc = 'form_06b_iacuc';
    case Form06C = 'form_06c';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
