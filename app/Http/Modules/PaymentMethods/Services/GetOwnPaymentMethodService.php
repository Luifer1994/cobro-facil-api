<?php

namespace App\Http\Modules\PaymentMethods\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\PaymentMethods\Resources\PaymentMethodResource;
use App\Support\Result;

/** Las cuentas personales de quien consulta (su Nequi, su banco…): donde le consignan y desde donde presta o paga. */
class GetOwnPaymentMethodService extends BaseService
{
    public function __construct(private PaymentMethodRepository $paymentMethodRepository) {}

    public function execute(): Result
    {
        try {
            $methods = $this->paymentMethodRepository->ownedBy((string) auth()->id());

            return Result::success(data: $methods->map(fn ($method) => (new PaymentMethodResource($method))->resolve())->values(), message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
