<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Support\Result;

/** Los pagos de un crédito, del más reciente al más viejo (también los anulados). */
class GetByLoanPaymentService extends BaseService
{
    public function __construct(private PaymentRepository $paymentRepository) {}

    public function execute(string $loanId): Result
    {
        try {
            return Result::success(
                message: self::MESSAGE_GETS_SUCCESS,
                data: $this->paymentRepository->getByLoan($loanId)->map(fn ($payment) => (new PaymentResource($payment))->resolve())->values(),
            );
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
