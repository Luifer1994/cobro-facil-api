<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Support\Result;

/** Los pagos de un crédito, del más reciente al más viejo (también los anulados). Solo si el crédito es de una ruta en la que trabaja. */
class GetByLoanPaymentService extends BaseService
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private LoanRepository $loanRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(string $loanId): Result
    {
        try {
            $routeId = $this->loanRepository->routeOf($loanId);
            if (! $routeId || ! $this->collectionRouteRepository->getForUser(auth()->user())->contains('id', $routeId)) {
                return Result::failure(error: 'No encontramos este crédito.', code: 404);
            }

            return Result::success(
                message: self::MESSAGE_GETS_SUCCESS,
                data: $this->paymentRepository->getByLoan($loanId)->map(fn ($payment) => (new PaymentResource($payment))->resolve())->values(),
            );
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
