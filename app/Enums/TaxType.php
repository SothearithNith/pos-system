<?php

namespace App\Enums;

enum TaxType: string
{
    case Exclusive = 'exclusive';
    case Inclusive = 'inclusive';

    public function label(): string
    {
        return match ($this) {
            self::Exclusive => 'Exclusive (added to price)',
            self::Inclusive => 'Inclusive (already in price)',
        };
    }
}
