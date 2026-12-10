<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Support\Result;

/** Un pago con los datos del recibo. */
class GetByIdPaymentService extends BaseService
{
    public function __construct(private PaymentRepository $paymentRepository) {}

    public function execute(string $id): Result
    {
        try {
            $payment = $this->paymentRepository->getById($id);
            if (! $payment || $payment->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este pago en la ruta en la que trabajas.', code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new PaymentResource($payment, receipt: true))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
