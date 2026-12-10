<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Cálculo de cuotas y estado de un crédito. Es el mismo de `src/lib/loan/loan.js` en la app, paso por paso:
 * si cambia uno, cambia el otro (tests/Unit/LoanCalculatorTest compara los dos con los mismos casos).
 * - total = monto × (1 + tasa); cuota = total ÷ cuotas redondeada hacia arriba; la última ajusta.
 * - Una cuota que cae en un día sin cobro o en festivo pasa al siguiente día hábil.
 */
class LoanCalculator
{
    /**
     * @param  array{amount:int, interest_rate:float, installments_count:int, frequency:string, every_days?:?int,
     *               off_days?:int[], skip_holidays?:bool, rounding?:int, start_date:string}  $terms
     * @param  array<string,string>  $holidays  'Y-m-d' => nombre
     */
    public static function schedule(array $terms, array $holidays): array
    {
        $amount = max(0, (int) round((float) ($terms['amount'] ?? 0)));
        $rate = max(0, (float) ($terms['interest_rate'] ?? 0)) / 100;
        $count = max(1, (int) round((float) ($terms['installments_count'] ?? 1)));
        $rounding = (int) ($terms['rounding'] ?? 100) ?: 100;
        $total = (int) round($amount * (1 + $rate));
        $value = (int) (ceil($total / $count / $rounding) * $rounding);
        $offDays = array_map('intval', $terms['off_days'] ?? []);
        $skipHolidays = ($terms['skip_holidays'] ?? true) !== false;
        $start = CarbonImmutable::parse($terms['start_date'])->startOfDay();
        $frequency = $terms['frequency'] ?? 'diario';
        $step = match ($frequency) {
            'semanal' => 7,
            'quincenal' => 15,
            'cada' => max(1, (int) ($terms['every_days'] ?? 2)),
            default => 1,
        };

        $isWorkday = fn (CarbonImmutable $day) => ! in_array($day->dayOfWeek, $offDays, true)
            && ! ($skipHolidays && isset($holidays[$day->toDateString()]));

        $installments = [];
        $skipped = [];
        $base = $start;
        $accumulated = 0;
        for ($i = 0; $i < $count; $i++) {
            $target = $frequency === 'mensual'
                ? $start->startOfMonth()->addMonthsNoOverflow($i + 1)->setDay(min($start->day, 28))
                : $base->addDays($step);

            $due = $target;
            while (! $isWorkday($due)) {
                $skipped[$due->toDateString()] ??= $holidays[$due->toDateString()] ?? 'Día sin cobro';
                $due = $due->addDay();
            }

            $amountDue = $i === $count - 1 ? $total - $accumulated : min($value, $total - $accumulated);
            $installments[] = ['number' => $i + 1, 'due_date' => $due->toDateString(), 'amount' => max(0, $amountDue), 'paid' => 0];
            $accumulated += $amountDue;
            $base = $frequency === 'diario' ? $due : $target;
        }

        $end = $installments === [] ? $start : CarbonImmutable::parse(end($installments)['due_date']);
        $days = max(1, (int) round($start->diffInDays($end)));

        return [
            'amount' => $amount,
            'interest_rate' => $rate * 100,
            'total' => $total,
            'interest' => $total - $amount,
            'installment_amount' => $value,
            'installments' => $installments,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'term_days' => $days,
            'monthly_rate' => round($rate * 100 / $days * 30, 1),
            'skipped' => collect($skipped)->map(fn ($reason, $date) => ['date' => $date, 'reason' => $reason])->values()->all(),
            'frequency' => $frequency,
        ];
    }

    /**
     * Estado a una fecha. `installments`: [['due_date', 'amount', 'paid'], …].
     * state: al-dia | atrasado (1 a overdueAfter − 1 vencidas) | mora (overdueAfter o más) | pagado.
     */
    public static function status(iterable $installments, string $today, int $overdueAfter = 3): array
    {
        $overdue = $overdueCount = $dueToday = $balance = $paid = 0;
        $firstOverdue = null;
        foreach ($installments as $installment) {
            $owes = (int) $installment['amount'] - (int) $installment['paid'];
            $balance += $owes;
            $paid += (int) $installment['paid'];
            if ($owes <= 0) {
                continue;
            }
            if ($installment['due_date'] < $today) {
                $overdue += $owes;
                $overdueCount++;
                $firstOverdue ??= $installment['due_date'];
            } elseif ($installment['due_date'] === $today) {
                $dueToday += $owes;
            }
        }

        $daysLate = $firstOverdue ? (int) CarbonImmutable::parse($firstOverdue)->diffInDays(CarbonImmutable::parse($today)) : 0;
        $state = match (true) {
            $balance <= 0 => 'pagado',
            $overdueCount === 0 => 'al-dia',
            $overdueCount < max(1, $overdueAfter) => 'atrasado',
            default => 'mora',
        };

        return [
            'overdue' => $overdue,
            'overdue_count' => $overdueCount,
            'due_today' => $dueToday,
            'to_collect_today' => $overdue + $dueToday,
            'balance' => $balance,
            'paid' => $paid,
            'days_late' => $daysLate,
            'state' => $state,
        ];
    }
}
