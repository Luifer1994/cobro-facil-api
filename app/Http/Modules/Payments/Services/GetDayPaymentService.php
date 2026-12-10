<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\PaymentAllocator;
use App\Support\Result;

/**
 * La ruta del día: los créditos activos que deben algo hoy (lo vencido más la cuota de hoy) y los que ya se visitaron
 * (pagaron o "no pagó"). Primero los pendientes: por cercanía si llega la ubicación, si no los de mora primero.
 */
class GetDayPaymentService extends BaseService
{
    private const SEVERITY = ['mora' => 0, 'atrasado' => 1, 'al-dia' => 2, 'pagado' => 3];

    public function __construct(
        private LoanRepository $loanRepository,
        private PaymentRepository $paymentRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routeId = app('active_route_id');
            $today = BusinessDate::today();
            [$from, $to] = BusinessDate::range($today);
            $overdueAfter = $this->businessSettingRepository->current()->overdue_after;
            $lat = isset($data['latitude']) ? (float) $data['latitude'] : null;
            $lng = isset($data['longitude']) ? (float) $data['longitude'] : null;

            $paid = $this->paymentRepository->paidByLoanOnDay($routeId, $from, $to);
            $visits = $this->paymentRepository->visitsByLoanOnDay($routeId, $from, $to);
            $loans = $this->loanRepository->getActiveForDay($routeId, array_keys($paid));

            $items = $loans->map(function ($loan) use ($today, $overdueAfter, $paid, $visits, $lat, $lng) {
                $status = $loan->statusOn($today, $overdueAfter);
                $payment = $paid[$loan->id] ?? null;
                $visit = $visits[$loan->id] ?? null;
                if ($status['to_collect_today'] <= 0 && ! $payment && ! $visit) {
                    return null;
                }
                $client = $loan->client;

                return [
                    'loan_id' => $loan->id,
                    'code' => $loan->code(),
                    'state' => $status['state'],
                    'installment_amount' => $loan->installment_amount,
                    'to_collect_today' => $status['to_collect_today'],
                    'overdue' => $status['overdue'],
                    'overdue_count' => $status['overdue_count'],
                    'days_late' => $status['days_late'],
                    'balance' => $status['balance'],
                    'client' => [
                        'id' => $client->id,
                        'name' => $client->name,
                        'phone' => $client->phone,
                        'photo_url' => $client->photo_url,
                        'address' => $client->address,
                        'neighborhood' => $client->neighborhood,
                        'latitude' => $client->latitude,
                        'longitude' => $client->longitude,
                    ],
                    'distance_meters' => PaymentAllocator::distance($lat, $lng, $client->latitude, $client->longitude),
                    'visit' => match (true) {
                        $payment !== null => ['result' => 'paid', 'amount' => $payment['amount'], 'at' => (string) $payment['at']],
                        $visit !== null => ['result' => 'no_pay', 'reason' => CollectionVisit::REASONS[$visit['reason']] ?? $visit['reason'], 'at' => $visit['at']?->toIso8601String()],
                        default => null,
                    },
                ];
            })->filter()->values();

            $pending = $items->filter(fn ($item) => $item['visit'] === null)
                ->sortBy(fn ($item) => [
                    $item['distance_meters'] ?? PHP_INT_MAX,
                    self::SEVERITY[$item['state']] ?? 9,
                    $item['client']['name'],
                ])->values();
            $done = $items->filter(fn ($item) => $item['visit'] !== null)->sortByDesc(fn ($item) => $item['visit']['at'])->values();

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: [
                'date' => $today,
                'summary' => [
                    'collected' => array_sum(array_column($paid, 'amount')),
                    'pending' => (int) $pending->sum('to_collect_today'),
                    'visits' => $items->count(),
                    'visited' => $done->count(),
                    'no_pay' => $done->filter(fn ($item) => $item['visit']['result'] === 'no_pay')->count(),
                ],
                'pending' => $pending,
                'done' => $done,
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
