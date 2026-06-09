<?php

namespace App;

enum ProtocolVersionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Superseded = 'superseded';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
