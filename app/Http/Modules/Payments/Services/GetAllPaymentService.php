<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Support\BusinessDate;
use App\Support\Result;

/** Pagos de la ruta activa en un día (hoy si no llega fecha). */
class GetAllPaymentService extends BaseService
{
    public function __construct(private PaymentRepository $paymentRepository) {}

    public function execute(array $data): Result
    {
        try {
            [$from, $to] = BusinessDate::range($data['date'] ?? BusinessDate::today());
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
