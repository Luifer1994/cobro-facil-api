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
            $methods = $this->paymentMethodRepository->getAll(
                (int) ($data['limit'] ?? 10),
                $data['search'] ?? null,
                isset($data['active']) ? (bool) $data['active'] : null,
                $data['kind'] ?? null,
            );
            $methods->setCollection(
                $methods->getCollection()->map(fn ($method) => (new PaymentMethodResource($method))->resolve())
            );

            return Result::success(data: $methods, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
