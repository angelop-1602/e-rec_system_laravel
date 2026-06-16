<?php

namespace App;

enum ProtocolFileStatus: string
{
    case Active = 'active';
    case Revised = 'revised';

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
            self::Active => 'Active',
            self::Revised => 'Revised',
        };
    }
}
