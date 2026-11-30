<?php

namespace App\Support;

/** Rupiah formatting: Rp367.000 (decimals only when not whole). */
class Money
{
    public static function format(mixed $amount): string
    {
        $value = (float) $amount;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;

        return 'Rp'.number_format($value, $decimals, ',', '.');
    }
}
