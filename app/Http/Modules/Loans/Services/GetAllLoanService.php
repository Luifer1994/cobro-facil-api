<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Loans\Resources\LoanResource;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** Créditos de la ruta activa. */
class GetAllLoanService extends BaseService
{
    public function __construct(
        private LoanRepository $loanRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $overdueAfter = $this->businessSettingRepository->current()->overdue_after;
            $loans = $this->loanRepository->getAll(
                app('active_route_id'),
                (int) ($data['limit'] ?? 10),
                $data['search'] ?? null,
                $data['filter'] ?? 'active',
                BusinessDate::today(),
                $overdueAfter,
                array_intersect_key($data, array_flip(['date_by', 'date_from', 'date_to', 'frequency', 'origin'])),
            );
            $loans->setCollection($loans->getCollection()->map(fn ($loan) => (new LoanResource($loan, $overdueAfter))->resolve()));

            return Result::success(data: $loans, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
