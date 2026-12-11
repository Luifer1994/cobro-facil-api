<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Cómo paga un cliente, cuota por cuota (todas sus rutas). Puro: recibe las cuotas y devuelve las cuentas.
 *
 * Cuenta cada cuota que ya se pagó o ya venció:
 * - a tiempo: se terminó de pagar (`covered_at`, el último cobro válido que la tocó) el día que tocaba o antes;
 * - tarde: se terminó de pagar después (los días de atraso cuentan);
 * - vencida: no se ha pagado y ya pasó su día, en un crédito activo (atraso hasta hoy). Lo que quedó sin pagar en un
 *   crédito renovado no cuenta: lo saldó la renovación.
 *
 * Puntaje: A ≥ 90 % a tiempo · B ≥ 75 % · C ≥ 50 % · D menos. Baja un punto si hoy está en mora (algún crédito con más
 * cuotas vencidas que `overdueAfter`) y otro si el mayor atraso pasa de 15 días. Sin cuotas para contar: null (nuevo).
 *
 * `installments`: filas con loan_id, loan_status, due_date, amount, paid, covered_at (UTC o null).
 */
class PayScore
{
    public const SCORES = ['A', 'B', 'C', 'D'];

    /** Desde este atraso (días) un pago tarde pesa como mora. */
    public const SEVERE_DAYS = 15;

    public static function evaluate(Collection $installments, string $today, int $overdueAfter): array
    {
        $loans = [];
        $onTime = $late = $overdue = 0;
        $daysLate = [];
        foreach ($installments as $row) {
            $loanId = $row->loan_id;
            $loans[$loanId] ??= ['on_time' => 0, 'late' => 0, 'overdue' => 0, 'max_days_late' => 0, 'last_paid_on' => null];
            $due = substr((string) $row->due_date, 0, 10);
            if ((int) $row->paid >= (int) $row->amount) {
                $coveredOn = $row->covered_at ? BusinessDate::of(CarbonImmutable::parse($row->covered_at, 'UTC')) : $due;
                $delay = max(0, (int) CarbonImmutable::parse($due)->diffInDays(CarbonImmutable::parse($coveredOn), false));
                $delay > 0 ? $late++ : $onTime++;
                $loans[$loanId][$delay > 0 ? 'late' : 'on_time']++;
                $loans[$loanId]['last_paid_on'] = max($loans[$loanId]['last_paid_on'] ?? '', $coveredOn);
            } elseif ($due < $today && $row->loan_status === 'active') {
                $delay = (int) CarbonImmutable::parse($due)->diffInDays(CarbonImmutable::parse($today));
                $overdue++;
                $loans[$loanId]['overdue']++;
            } else {
                continue;
            }
            $daysLate[] = $delay;
            $loans[$loanId]['max_days_late'] = max($loans[$loanId]['max_days_late'], $delay);
        }

        $counted = $onTime + $late + $overdue;
        $onTimePct = $counted ? (int) round($onTime / $counted * 100) : null;
        $inMora = collect($loans)->contains(fn ($loan) => $loan['overdue'] > $overdueAfter);
        $maxDaysLate = $daysLate ? max($daysLate) : 0;
        $lateOnes = array_filter($daysLate);

        return [
            'score' => self::score($onTimePct, $inMora, $maxDaysLate),
            'on_time_pct' => $onTimePct,
            'installments' => ['on_time' => $onTime, 'late' => $late, 'overdue' => $overdue],
            'max_days_late' => $maxDaysLate,
            'avg_days_late' => $lateOnes ? round(array_sum($lateOnes) / count($lateOnes), 1) : 0,
            'in_mora' => $inMora,
            'loans' => $loans,
        ];
    }

    private static function score(?int $onTimePct, bool $inMora, int $maxDaysLate): ?string
    {
        if ($onTimePct === null) {
            return $inMora ? 'D' : null;
        }
        $index = $onTimePct >= 90 ? 0 : ($onTimePct >= 75 ? 1 : ($onTimePct >= 50 ? 2 : 3));
        $index += ($inMora ? 1 : 0) + ($maxDaysLate > self::SEVERE_DAYS ? 1 : 0);

        return self::SCORES[min(3, $index)];
    }
}
