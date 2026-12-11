<?php

namespace App\Http\Modules\CashSessions\Support;

/**
 * La cuenta de una caja: base + recargas + cobrado en efectivo − créditos entregados en efectivo − gastos = lo que debe
 * entregar en efectivo. Lo cobrado por otros medios (Nequi, banco) no pasa por su mano: se muestra aparte.
 */
class CashAccount
{
    public static function expected(int $base, array $totals): int
    {
        return $base + $totals['top_ups'] + $totals['cash_collected'] - $totals['lent_cash'] - $totals['expenses'];
    }
}
