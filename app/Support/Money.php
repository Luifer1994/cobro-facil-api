<?php

namespace App\Support;

/** Pesos como los ve el usuario: $ 1.500.000. */
class Money
{
    public static function format(int|float $value): string
    {
        return '$ '.number_format((float) $value, 0, ',', '.');
    }
}
