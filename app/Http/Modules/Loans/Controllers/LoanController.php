<?php

namespace App\Http\Modules\Loans\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Loans\Requests\CreateLoanRequest;
use App\Http\Modules\Loans\Requests\GetAllLoanRequest;
use App\Http\Modules\Loans\Requests\RejectLoanRequest;
use App\Http\Modules\Loans\Requests\RenewLoanRequest;
use App\Http\Modules\Loans\Services\ApproveLoanService;
use App\Http\Modules\Loans\Services\CreateLoanService;
use App\Http\Modules\Loans\Services\GetAllLoanService;
use App\Http\Modules\Loans\Services\GetByClientLoanService;
use App\Http\Modules\Loans\Services\GetByIdLoanService;
use App\Http\Modules\Loans\Services\GetLoanContextService;
use App\Http\Modules\Loans\Services\GetLoanSummaryService;
use App\Http\Modules\Loans\Services\RejectLoanService;
use App\Http\Modules\Loans\Services\RenewLoanService;
use Illuminate\Http\JsonResponse;

class LoanController extends BaseController
{
    public function __construct(
        protected GetAllLoanService $getAllLoanService,
        protected GetLoanSummaryService $getLoanSummaryService,
        protected GetByIdLoanService $getByIdLoanService,
        protected GetByClientLoanService $getByClientLoanService,
        protected GetLoanContextService $getLoanContextService,
        protected CreateLoanService $createLoanService,
        protected RenewLoanService $renewLoanService,
        protected ApproveLoanService $approveLoanService,
        protected RejectLoanService $rejectLoanService,
    ) {}

    public function getAll(GetAllLoanRequest $request): JsonResponse
    {
        return $this->response($this->getAllLoanService->execute($request->validated()));
    }

    public function summary(): JsonResponse
    {
        return $this->response($this->getLoanSummaryService->execute());
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getByIdLoanService->execute($id));
    }

    public function byClient(string $clientId): JsonResponse
    {
        return $this->response($this->getByClientLoanService->execute($clientId));
    }

    public function context(): JsonResponse
    {
        return $this->response($this->getLoanContextService->execute());
    }

    public function store(CreateLoanRequest $request): JsonResponse
    {
        return $this->response($this->createLoanService->execute($request->validated()));
    }

    public function renew(RenewLoanRequest $request, string $id): JsonResponse
    {
        return $this->response($this->renewLoanService->execute($id, $request->validated()));
    }

    public function approve(string $id): JsonResponse
    {
        return $this->response($this->approveLoanService->execute($id));
    }

    public function reject(RejectLoanRequest $request, string $id): JsonResponse
    {
        return $this->response($this->rejectLoanService->execute($id, $request->validated()));
    }
}
