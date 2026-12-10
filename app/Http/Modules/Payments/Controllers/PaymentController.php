<?php

namespace App\Http\Modules\Payments\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Payments\Requests\CreatePaymentRequest;
use App\Http\Modules\Payments\Requests\CreateVisitNoteRequest;
use App\Http\Modules\Payments\Requests\CreateVisitPaymentRequest;
use App\Http\Modules\Payments\Requests\GetAllPaymentRequest;
use App\Http\Modules\Payments\Requests\GetDayPaymentRequest;
use App\Http\Modules\Payments\Requests\VoidPaymentRequest;
use App\Http\Modules\Payments\Services\CreatePaymentService;
use App\Http\Modules\Payments\Services\CreateVisitNoteService;
use App\Http\Modules\Payments\Services\CreateVisitPaymentService;
use App\Http\Modules\Payments\Services\GetAllPaymentService;
use App\Http\Modules\Payments\Services\GetByIdPaymentService;
use App\Http\Modules\Payments\Services\GetByLoanPaymentService;
use App\Http\Modules\Payments\Services\GetDayPaymentService;
use App\Http\Modules\Payments\Services\GetPaymentContextService;
use App\Http\Modules\Payments\Services\GetPaymentSummaryService;
use App\Http\Modules\Payments\Services\GetVisitNotesService;
use App\Http\Modules\Payments\Services\VoidPaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends BaseController
{
    public function __construct(
        protected GetDayPaymentService $getDayPaymentService,
        protected GetAllPaymentService $getAllPaymentService,
        protected GetPaymentSummaryService $getPaymentSummaryService,
        protected GetByIdPaymentService $getByIdPaymentService,
        protected GetByLoanPaymentService $getByLoanPaymentService,
        protected GetPaymentContextService $getPaymentContextService,
        protected CreatePaymentService $createPaymentService,
        protected CreateVisitPaymentService $createVisitPaymentService,
        protected VoidPaymentService $voidPaymentService,
        protected GetVisitNotesService $getVisitNotesService,
        protected CreateVisitNoteService $createVisitNoteService,
    ) {}

    public function day(GetDayPaymentRequest $request): JsonResponse
    {
        return $this->response($this->getDayPaymentService->execute($request->validated()));
    }

    public function getAll(GetAllPaymentRequest $request): JsonResponse
    {
        return $this->response($this->getAllPaymentService->execute($request->validated()));
    }

    public function summary(GetAllPaymentRequest $request): JsonResponse
    {
        return $this->response($this->getPaymentSummaryService->execute($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getByIdPaymentService->execute($id));
    }

    public function byLoan(string $loanId): JsonResponse
    {
        return $this->response($this->getByLoanPaymentService->execute($loanId));
    }

    public function context(string $loanId): JsonResponse
    {
        return $this->response($this->getPaymentContextService->execute($loanId));
    }

    public function store(CreatePaymentRequest $request): JsonResponse
    {
        return $this->response($this->createPaymentService->execute($request->validated()));
    }

    public function noPay(CreateVisitPaymentRequest $request): JsonResponse
    {
        return $this->response($this->createVisitPaymentService->execute($request->validated()));
    }

    public function void(VoidPaymentRequest $request, string $id): JsonResponse
    {
        return $this->response($this->voidPaymentService->execute($id, $request->validated()));
    }

    public function visitNotes(): JsonResponse
    {
        return $this->response($this->getVisitNotesService->execute());
    }

    public function storeVisitNote(CreateVisitNoteRequest $request): JsonResponse
    {
        return $this->response($this->createVisitNoteService->execute($request->validated()));
    }
}
