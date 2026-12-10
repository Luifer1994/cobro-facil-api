<?php

namespace App\Http\Modules\Expenses\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Expenses\Models\Expense;
use App\Http\Modules\Expenses\Repositories\ExpenseRepository;
use App\Http\Modules\Expenses\Resources\ExpenseResource;
use App\Support\Result;

/** Anula un gasto de la ruta activa (queda con quién, cuándo y por qué). */
class VoidExpenseService extends BaseService
{
    public function __construct(private ExpenseRepository $expenseRepository) {}

    public function execute(string $id, array $data): Result
    {
        try {
            $expense = $this->expenseRepository->getById($id);
            if (! $expense || $expense->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos ese gasto en la ruta en la que trabajas.', code: 404);
            }
            if ($expense->status === Expense::STATUS_VOIDED) {
                return Result::failure(error: 'Ese gasto ya estaba anulado.', code: 422);
            }

            $expense = $this->expenseRepository->void($expense, [
                'status' => Expense::STATUS_VOIDED,
                'voided_by' => auth()->id(),
                'voided_at' => now(),
                'void_reason' => trim($data['reason']),
            ]);

            return Result::success(message: 'Gasto anulado.', data: (new ExpenseResource($expense))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos anular el gasto.', message: $th->getMessage());
        }
    }
}
