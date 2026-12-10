<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** Lo cobrado en el día por medio de pago, para las cifras de arriba del listado. */
class GetPaymentSummaryService extends BaseService
{
    public function __construct(private PaymentRepository $paymentRepository) {}

    public function execute(array $data): Result
    {
        try {
            $date = $data['date'] ?? BusinessDate::today();
            [$from, $to] = BusinessDate::range($date);

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: [
                'date' => $date,
                ...$this->paymentRepository->summary(app('active_route_id'), $from, $to),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
