<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Support\BusinessDate;
use App\Support\Result;

/** Pagos de la ruta activa en un día (hoy si no llega fecha), en un rango o todos. */
class GetAllPaymentService extends BaseService
{
    /** Antes de esto no hay cobros: es el inicio de "todo". */
    private const FIRST_DAY = '2000-01-01';

    public function __construct(private PaymentRepository $paymentRepository) {}

    public function execute(array $data): Result
    {
        try {
            // Un día (`date`, por defecto hoy), un rango (`from`/`to`) o todo (`all`).
            $start = ! empty($data['all']) ? self::FIRST_DAY : ($data['from'] ?? $data['date'] ?? BusinessDate::today());
            [$from] = BusinessDate::range($start);
            [, $to] = BusinessDate::range(! empty($data['all']) ? BusinessDate::today() : ($data['to'] ?? $data['from'] ?? $data['date'] ?? BusinessDate::today()));
            $payments = $this->paymentRepository->getAll(
                app('active_route_id'),
                $from,
                $to,
                (int) ($data['limit'] ?? 10),
                $data['search'] ?? null,
                $data['payment_method_id'] ?? null,
                $data['status'] ?? 'all',
            );
            $payments->setCollection($payments->getCollection()->map(fn ($payment) => (new PaymentResource($payment))->resolve()));

            return Result::success(data: $payments, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
