<?php

namespace App\Http\Modules\Expenses\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Expenses\Requests\CreateExpenseRequest;
use App\Http\Modules\Expenses\Requests\GetAllExpenseRequest;
use App\Http\Modules\Expenses\Requests\SaveExpenseCategoryRequest;
use App\Http\Modules\Expenses\Requests\VoidExpenseRequest;
use App\Http\Modules\Expenses\Services\CreateExpenseService;
use App\Http\Modules\Expenses\Services\GetAllExpenseCategoryService;
use App\Http\Modules\Expenses\Services\GetAllExpenseService;
use App\Http\Modules\Expenses\Services\GetExpenseSummaryService;
use App\Http\Modules\Expenses\Services\SaveExpenseCategoryService;
use App\Http\Modules\Expenses\Services\VoidExpenseService;
use Illuminate\Http\JsonResponse;

class ExpenseController extends BaseController
{
    public function __construct(
        protected GetAllExpenseService $getAllExpenseService,
        protected GetExpenseSummaryService $getExpenseSummaryService,
        protected CreateExpenseService $createExpenseService,
        protected VoidExpenseService $voidExpenseService,
        protected GetAllExpenseCategoryService $getAllExpenseCategoryService,
        protected SaveExpenseCategoryService $saveExpenseCategoryService,
    ) {}

    public function getAll(GetAllExpenseRequest $request): JsonResponse
    {
        return $this->response($this->getAllExpenseService->execute($request->validated()));
    }

    public function summary(GetAllExpenseRequest $request): JsonResponse
    {
        return $this->response($this->getExpenseSummaryService->execute($request->validated()));
    }

    public function store(CreateExpenseRequest $request): JsonResponse
    {
        return $this->response($this->createExpenseService->execute($request->validated()));
    }

    public function void(VoidExpenseRequest $request, string $id): JsonResponse
    {
        return $this->response($this->voidExpenseService->execute($id, $request->validated()));
    }

    public function categories(): JsonResponse
    {
        return $this->response($this->getAllExpenseCategoryService->execute());
    }

    public function storeCategory(SaveExpenseCategoryRequest $request): JsonResponse
    {
        return $this->response($this->saveExpenseCategoryService->execute(null, $request->validated()));
    }

    public function updateCategory(SaveExpenseCategoryRequest $request, string $id): JsonResponse
    {
        return $this->response($this->saveExpenseCategoryService->execute($id, $request->validated()));
    }
}
