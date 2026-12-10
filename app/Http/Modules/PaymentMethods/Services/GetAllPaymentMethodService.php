<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;

class GetAllPaymentMethodService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(array $data): Result
    {
        try {
            $this->paymentMethodRepository->ensureCash();
            $methods = $this->paymentMethodRepository->getAll(isset($data['active']) ? (bool) $data['active'] : null);

            return Result::success(
                message: self::MESSAGE_GETS_SUCCESS,
                data: $methods->map(fn ($method) => (new PaymentMethodResource($method))->resolve())->values()
            );
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
