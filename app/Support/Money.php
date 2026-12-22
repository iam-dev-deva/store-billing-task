<?php

namespace App\Support;

class Money
{
    /** "12.50" or 12.5 (rupees) -> 1250 (paise) */
    public static function toPaise(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** 1250 -> "12.50" */
    public static function format(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }
}
