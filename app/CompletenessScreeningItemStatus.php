<?php

namespace App;

enum CompletenessScreeningItemStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Returned = 'returned';
    case Missing = 'missing';
    case None = 'none';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
