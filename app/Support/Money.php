<?php

namespace App\Support;

/** La plata como la ve el usuario, en la moneda del negocio: $ 1.500.000 en Colombia, S/ 1,500.50 en Perú (guardado 150050). */
class Money
{
    public static function format(int|float $value, ?Country $country = null): string
    {
        $money = ($country ?? Country::current())->money();
        $units = 10 ** $money['decimals'];
        $value = (int) round((float) $value);
        // Los centavos solo se muestran si los hay.
        $decimals = $value % $units === 0 ? 0 : $money['decimals'];
        [$point, $thousands] = $money['locale'] === 'es-MX' ? ['.', ','] : [',', '.'];

        return $money['symbol'].' '.number_format($value / $units, $decimals, $point, $thousands);
    }
}
