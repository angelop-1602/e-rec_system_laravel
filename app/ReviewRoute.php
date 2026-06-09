<?php

namespace App;

enum ReviewRoute: string
{
    case Exempted = 'exempted';
    case Expedited = 'expedited';
    case FullBoard = 'full_board';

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
            self::Exempted => 'Exempted',
            self::Expedited => 'Expedited',
            self::FullBoard => 'Full Board',
        };
    }
}
