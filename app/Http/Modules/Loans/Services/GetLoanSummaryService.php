<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** Cifras de la cartera de la ruta activa. */
class GetLoanSummaryService extends BaseService
{
    public function __construct(private LoanRepository $loanRepository) {}

    public function execute(): Result
    {
        try {
            return Result::success(data: $this->loanRepository->summary(app('active_route_id'), BusinessDate::today()), message: self::MESSAGE_GET_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
