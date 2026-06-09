<?php

namespace App;

enum AppRole: string
{
    case Chair = 'chair';
    case Reviewer = 'reviewer';
    case Admin = 'admin';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
