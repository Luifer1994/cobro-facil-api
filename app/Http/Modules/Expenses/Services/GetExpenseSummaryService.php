<?php

namespace App\Http\Modules\Expenses\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Expenses\Repositories\ExpenseCategoryRepository;
use App\Http\Modules\Expenses\Repositories\ExpenseRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** Total del rango y, por categoría, cuánto se gastó y cuánto queda del tope diario (si el rango es un solo día). */
class GetExpenseSummaryService extends BaseService
{
    public function __construct(
        private ExpenseRepository $expenseRepository,
        private ExpenseCategoryRepository $categoryRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            // Sin rango: todo (con `all`); si no, hoy. El tope solo cuenta cuando el rango es un día.
            $today = BusinessDate::today();
            $everything = ! empty($data['all']) && empty($data['from']);
            $fromDay = $everything ? null : ($data['from'] ?? $today);
            $toDay = $everything ? null : ($data['to'] ?? $fromDay);
            [$from] = $fromDay ? BusinessDate::range($fromDay) : [null];
            [, $to] = $toDay ? BusinessDate::range($toDay) : [null, null];
            $totals = $this->expenseRepository->totalsByCategory(app('active_route_id'), $from, $to);
            $oneDay = $fromDay !== null && $fromDay === $toDay;

            $categories = $this->categoryRepository->getAll()->map(function ($category) use ($totals, $oneDay) {
                $spent = $totals[$category->id]['amount'] ?? 0;

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'icon' => $category->icon,
                    'amount' => $spent,
                    'count' => $totals[$category->id]['count'] ?? 0,
                    'daily_cap' => $category->daily_cap,
                    'left' => $oneDay && $category->daily_cap !== null ? max(0, $category->daily_cap - $spent) : null,
                ];
            })->filter(fn ($row) => $row['count'] > 0 || $row['daily_cap'] !== null)->values();

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: [
                'from' => $fromDay,
                'to' => $toDay,
                'total' => array_sum(array_column($totals, 'amount')),
                'count' => array_sum(array_column($totals, 'count')),
                'categories' => $categories,
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
