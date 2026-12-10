<?php

namespace App\Support;

/**
 * Reparte un pago en las cuotas. Primero lo vencido y lo de hoy (de la más vieja a la más nueva); lo que sobra va
 * según la configuración del negocio: `next` a las cuotas siguientes, `last` a las últimas (termina antes).
 * Tiene que dar lo mismo que `allocatePayment` de `src/lib/loan` en la app.
 */
class PaymentAllocator
{
    public const MODE_NEXT = 'next';

    public const MODE_LAST = 'last';

    /**
     * @param  iterable  $installments  objetos o arrays con number, due_date (Y-m-d o Carbon), amount, paid
     * @return array<int, array{number: int, amount: int}> lo que va a cada cuota, en el orden en que se aplicó
     */
    public static function allocate(iterable $installments, int $amount, string $today, string $mode = self::MODE_NEXT): array
    {
        $pending = [];
        foreach ($installments as $installment) {
            $row = (array) (is_array($installment) ? $installment : $installment->only(['number', 'due_date', 'amount', 'paid']));
            $owes = (int) $row['amount'] - (int) $row['paid'];
            if ($owes <= 0) {
                continue;
            }
            $due = $row['due_date'] instanceof \DateTimeInterface ? $row['due_date']->format('Y-m-d') : substr((string) $row['due_date'], 0, 10);
            $pending[] = ['number' => (int) $row['number'], 'due' => $due, 'owes' => $owes];
        }
        usort($pending, fn ($a, $b) => $a['number'] <=> $b['number']);

        $dueNow = array_values(array_filter($pending, fn ($row) => $row['due'] <= $today));
        $later = array_values(array_filter($pending, fn ($row) => $row['due'] > $today));
        if ($mode === self::MODE_LAST) {
            $later = array_reverse($later);
        }

        $left = $amount;
        $allocations = [];
        foreach ([...$dueNow, ...$later] as $row) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, $row['owes']);
            $allocations[] = ['number' => $row['number'], 'amount' => $take];
            $left -= $take;
        }

        return $allocations;
    }

    /** Distancia en metros entre dos puntos (para saber si cobró en la casa del cliente). */
    public static function distance(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?int
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }
        $rad = M_PI / 180;
        $a = sin(($lat2 - $lat1) * $rad / 2) ** 2 + cos($lat1 * $rad) * cos($lat2 * $rad) * sin(($lng2 - $lng1) * $rad / 2) ** 2;

        return (int) round(6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
