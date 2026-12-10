<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;

class GetByIdPaymentMethodService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(string $id): Result
    {
        try {
            $method = $this->paymentMethodRepository->getById($id);
            if (! $method) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new PaymentMethodResource($method))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
