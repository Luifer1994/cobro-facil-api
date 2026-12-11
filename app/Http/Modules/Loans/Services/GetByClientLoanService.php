<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Loans\Resources\LoanResource;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\Result;

/** Créditos del cliente en todas las rutas: para la ficha y para ver si ya debe en otra antes de prestarle. Los activos, con sus cuotas. */
class GetByClientLoanService extends BaseService
{
    public function __construct(
        private LoanRepository $loanRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    public function execute(string $clientId): Result
    {
        try {
            $overdueAfter = $this->businessSettingRepository->current()->overdue_after;
            $loans = $this->loanRepository->getByClient($clientId)->map(fn ($loan) => (new LoanResource($loan, $overdueAfter, $loan->status === Loan::STATUS_ACTIVE))->resolve());

            return Result::success(data: $loans->values(), message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
