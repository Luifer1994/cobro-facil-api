<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\Result;
use Carbon\CarbonImmutable;

/**
 * Cómo paga el cliente (docs/design-system: cliente-detalle, "Cómo paga"), sobre todas sus rutas:
 * - cada cuota que ya venció (o ya se pagó) cuenta: a tiempo (se terminó de pagar el día que tocaba o antes), tarde
 *   (después) o vencida sin pagar. Las que quedaron sin pagar en un crédito renovado no cuentan: las saldó la renovación;
 * - el puntaje A (casi siempre a tiempo) · B · C · D (mora frecuente) sale del % a tiempo y baja un punto si hoy está en mora;
 * - el calendario de las últimas 5 semanas (de lunes a domingo): pagó, abono parcial, no pagó o sin cobro ese día.
 * Sin cuotas vencidas todavía no hay puntaje (`score` null: cliente nuevo).
 */
class GetPayHistoryClientService extends BaseService
{
    public const WEEKS = 5;

    public function __construct(
        private ClientRepository $clientRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    public function execute(string $id): Result
    {
        try {
            if (! $this->clientRepository->getById($id)) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }
            $today = BusinessDate::today();
            $overdueAfter = (int) $this->businessSettingRepository->current()->overdue_after;
            $installments = $this->clientRepository->installmentsForHistory($id);

            $onTime = 0;
            $late = 0;
            $overdue = 0;
            $daysLate = [];
            $openOverdue = [];
            foreach ($installments as $row) {
                $due = substr((string) $row->due_date, 0, 10);
                $paid = (int) $row->paid >= (int) $row->amount;
                if ($paid) {
                    $coveredOn = $row->covered_at ? BusinessDate::of(CarbonImmutable::parse($row->covered_at, 'UTC')) : $due;
                    $delay = max(0, CarbonImmutable::parse($due)->diffInDays(CarbonImmutable::parse($coveredOn), false));
                    $delay > 0 ? $late++ : $onTime++;
                    $daysLate[] = (int) $delay;
                } elseif ($due < $today && $row->loan_status === 'active') {
                    $overdue++;
                    $daysLate[] = (int) CarbonImmutable::parse($due)->diffInDays(CarbonImmutable::parse($today));
                    $openOverdue[$row->loan_id] = ($openOverdue[$row->loan_id] ?? 0) + 1;
                }
            }

            $counted = $onTime + $late + $overdue;
            $onTimePct = $counted ? (int) round($onTime / $counted * 100) : null;
            $inMora = collect($openOverdue)->contains(fn ($count) => $count > $overdueAfter);
            $stats = $this->clientRepository->loanStats($id);

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: [
                'score' => $this->score($onTimePct, $inMora),
                'on_time_pct' => $onTimePct,
                'installments' => ['on_time' => $onTime, 'late' => $late, 'overdue' => $overdue],
                'max_days_late' => $daysLate ? max($daysLate) : 0,
                'avg_days_late' => $late + $overdue ? round(array_sum($daysLate) / ($late + $overdue), 1) : 0,
                'in_mora' => $inMora,
                'loans' => [
                    'active' => $stats['by_status']['active'] ?? 0,
                    'paid' => $stats['by_status']['paid'] ?? 0,
                    'renewed' => $stats['by_status']['renewed'] ?? 0,
                    'total' => array_sum(array_intersect_key($stats['by_status'], array_flip(['active', 'paid', 'renewed']))),
                ],
                'last_payment_at' => $stats['last_payment_at'] ? CarbonImmutable::parse($stats['last_payment_at'], 'UTC')->toIso8601String() : null,
                'calendar' => $this->calendar($id, $installments, $today),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }

    /** A ≥ 90 % a tiempo · B ≥ 75 % · C ≥ 50 % · D menos. En mora hoy, un punto menos. */
    private function score(?int $onTimePct, bool $inMora): ?string
    {
        if ($onTimePct === null) {
            return $inMora ? 'D' : null;
        }
        $scores = ['A', 'B', 'C', 'D'];
        $index = $onTimePct >= 90 ? 0 : ($onTimePct >= 75 ? 1 : ($onTimePct >= 50 ? 2 : 3));

        return $scores[min(3, $index + ($inMora ? 1 : 0))];
    }

    /**
     * Las últimas semanas día por día, de lunes a domingo: `paid` (cubrió lo que tocaba o pagó sin que tocara),
     * `partial` (abonó menos), `missed` (tocaba y no pagó, o dijo que no), `off` (no tocaba cobro) y `future`.
     */
    private function calendar(string $id, $installments, string $today): array
    {
        $end = CarbonImmutable::parse($today)->endOfWeek(CarbonImmutable::SUNDAY);
        $start = $end->subWeeks(self::WEEKS)->addDay();
        [$from] = BusinessDate::range($start->toDateString());
        [, $to] = BusinessDate::range($today);

        $paidByDay = [];
        foreach ($this->clientRepository->paymentsBetween($id, $from, $to) as $payment) {
            $day = BusinessDate::of(CarbonImmutable::parse($payment->recorded_at, 'UTC'));
            $paidByDay[$day] = ($paidByDay[$day] ?? 0) + (int) $payment->amount;
        }
        $noPayDays = [];
        foreach ($this->clientRepository->noPayVisitsBetween($id, $from, $to) as $recordedAt) {
            $noPayDays[BusinessDate::of(CarbonImmutable::parse($recordedAt, 'UTC'))] = true;
        }
        $dueByDay = [];
        foreach ($installments as $row) {
            $day = substr((string) $row->due_date, 0, 10);
            if ($row->loan_status !== 'renewed' || (int) $row->paid >= (int) $row->amount) {
                $dueByDay[$day] = ($dueByDay[$day] ?? 0) + (int) $row->amount;
            }
        }

        $days = [];
        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $paid = $paidByDay[$key] ?? 0;
            $due = $dueByDay[$key] ?? 0;
            $state = match (true) {
                $key > $today => 'future',
                $paid > 0 && ($due === 0 || $paid >= $due) => 'paid',
                $paid > 0 => 'partial',
                isset($noPayDays[$key]) => 'missed',
                $due > 0 && $key < $today => 'missed',
                $due > 0 => 'future',
                default => 'off',
            };
            $days[] = ['date' => $key, 'state' => $state, 'paid' => $paid, 'due' => $due];
        }

        return $days;
    }
}
