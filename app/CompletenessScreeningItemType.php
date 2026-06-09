<?php

namespace App;

enum CompletenessScreeningItemType: string
{
    case Field = 'field';
    case Document = 'document';
    case CustomDocument = 'custom_document';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
