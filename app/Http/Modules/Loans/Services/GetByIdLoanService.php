<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Loans\Resources\LoanResource;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\Result;

/** Detalle con cuotas. Solo si el crédito es de una ruta en la que trabaja el usuario. */
class GetByIdLoanService extends BaseService
{
    public function __construct(
        private LoanRepository $loanRepository,
        private CollectionRouteRepository $collectionRouteRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    public function execute(string $id): Result
    {
        try {
            $loan = $this->loanRepository->getById($id);
            if (! $loan || ! $this->collectionRouteRepository->getForUser(auth()->user())->contains('id', $loan->collection_route_id)) {
                return Result::failure(error: 'No encontramos este crédito.', code: 404);
            }

            $overdueAfter = $this->businessSettingRepository->current()->overdue_after;

            return Result::success(data: (new LoanResource($loan, $overdueAfter, true))->resolve(), message: self::MESSAGE_GET_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
