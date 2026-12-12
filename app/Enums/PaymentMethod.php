<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Upi = 'upi';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
