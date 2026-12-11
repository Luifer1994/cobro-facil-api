<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\PayScore;
use App\Support\Result;
use Carbon\CarbonImmutable;

/**
 * Cómo paga el cliente (docs/design-system: cliente-detalle, "Cómo paga"), sobre todas sus rutas:
 * - el puntaje y sus cuentas (App\Support\PayScore: A–D, % a tiempo, atrasos), que además queda guardado en el cliente;
 * - cada crédito con cómo se pagó (`history`: "pagado sin atrasos", "2 días de atraso", "renovado con saldo de…");
 * - el calendario de las últimas 5 semanas (de lunes a domingo): pagó, abono parcial, no pagó o sin cobro ese día.
 */
class GetPayHistoryClientService extends BaseService
{
    public const WEEKS = 5;

    public function __construct(
        private ClientRepository $clientRepository,
        private BusinessSettingRepository $businessSettingRepository,
        private LoanRepository $loanRepository,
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
            $evaluation = PayScore::evaluate($installments, $today, $overdueAfter);
            // Lo que se ve queda guardado: el listado y el celular muestran el mismo puntaje.
            $this->clientRepository->saveScore($id, $evaluation);
            $loans = $this->loanRepository->getByClient($id);
            $stats = $this->clientRepository->loanStats($id);

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: [
                'score' => $evaluation['score'],
                'on_time_pct' => $evaluation['on_time_pct'],
                'installments' => $evaluation['installments'],
                'max_days_late' => $evaluation['max_days_late'],
                'avg_days_late' => $evaluation['avg_days_late'],
                'in_mora' => $evaluation['in_mora'],
                'loans' => [
                    'active' => $stats['by_status']['active'] ?? 0,
                    'paid' => $stats['by_status']['paid'] ?? 0,
                    'renewed' => $stats['by_status']['renewed'] ?? 0,
                    'total' => array_sum(array_intersect_key($stats['by_status'], array_flip(['active', 'paid', 'renewed']))),
                    'lent' => (int) $loans->whereIn('status', ['active', 'paid', 'renewed'])->sum('amount'),
                ],
                'last_payment_at' => $stats['last_payment_at'] ? CarbonImmutable::parse($stats['last_payment_at'], 'UTC')->toIso8601String() : null,
                'history' => $this->history($loans, $evaluation['loans']),
                'calendar' => $this->calendar($id, $installments, $today),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }

    /**
     * Cada crédito (activos, pagados y renovados), del más nuevo al más viejo, con cómo se pagó: cuotas a tiempo, tarde y
     * vencidas, el mayor atraso, cuándo se terminó de pagar y con qué saldo se renovó.
     */
    private function history($loans, array $byLoan): array
    {
        return $loans->whereIn('status', ['active', 'paid', 'renewed'])->map(function ($loan) use ($byLoan) {
            $stats = $byLoan[$loan->id] ?? ['on_time' => 0, 'late' => 0, 'overdue' => 0, 'max_days_late' => 0, 'last_paid_on' => null];

            return [
                'id' => $loan->id,
                'code' => $loan->code(),
                'status' => $loan->status,
                'route' => $loan->route?->name,
                'amount' => (int) $loan->amount,
                'installments_count' => (int) $loan->installments_count,
                'frequency' => $loan->frequency,
                'start_date' => $loan->start_date?->toDateString(),
                'end_date' => $loan->end_date?->toDateString(),
                'closed_on' => $loan->status === 'paid' ? $stats['last_paid_on'] : null,
                'on_time' => $stats['on_time'],
                'late' => $stats['late'],
                'overdue' => $stats['overdue'],
                'max_days_late' => $stats['max_days_late'],
                'renewed_with' => $loan->status === 'renewed' && $loan->renewal ? ['code' => $loan->renewal->code(), 'balance' => (int) $loan->renewal->renewal_balance] : null,
            ];
        })->values()->all();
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
