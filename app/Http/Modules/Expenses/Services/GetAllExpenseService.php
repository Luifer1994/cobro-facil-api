<?php

namespace App\Http\Modules\Expenses\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Expenses\Repositories\ExpenseRepository;
use App\Http\Modules\Expenses\Resources\ExpenseResource;
use App\Support\BusinessDate;
use App\Support\Result;

/** Gastos de la ruta activa entre dos días (por defecto hoy), los más nuevos primero. */
class GetAllExpenseService extends BaseService
{
    public function __construct(private ExpenseRepository $expenseRepository) {}

    public function execute(array $data): Result
    {
        try {
            // Sin rango: todos los de la ruta.
            [$from] = isset($data['from']) ? BusinessDate::range($data['from']) : [null];
            [, $to] = isset($data['from']) ? BusinessDate::range($data['to'] ?? $data['from']) : [null, null];
            $expenses = $this->expenseRepository->getAll(
                app('active_route_id'),
                $from,
                $to,
                (int) ($data['limit'] ?? 10),
                $data['expense_category_id'] ?? null,
                $data['status'] ?? 'all',
                $data['spent_by'] ?? null,
            );
            $expenses->setCollection($expenses->getCollection()->map(fn ($expense) => (new ExpenseResource($expense))->resolve()));

            return Result::success(data: $expenses, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
