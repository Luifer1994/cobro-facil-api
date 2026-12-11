<?php

namespace App\Http\Modules\Expenses\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Expenses\Models\Expense;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ExpenseRepository extends BaseRepository
{
    private const RELATIONS = ['category:id,name,icon', 'spender:id,name', 'voider:id,name', 'payments.paymentMethod:id,name,is_system,logo_url'];

    public function __construct(protected Expense $expense)
    {
        parent::__construct($expense);
    }

    public function getById(string $id): ?Expense
    {
        return $this->expense->newQuery()->with(self::RELATIONS)->where('id', $id)->first();
    }

    /** `from`/`to` null: todos. `spentBy`: solo los de esa persona. */
    public function getAll(string $routeId, ?string $from, ?string $to, int $limit, ?string $categoryId, string $status, ?string $spentBy = null): LengthAwarePaginator
    {
        return $this->between($routeId, $from, $to)
            ->with(self::RELATIONS)
            ->when($spentBy, fn ($query) => $query->where('spent_by', $spentBy))
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($categoryId, fn ($query) => $query->where('expense_category_id', $categoryId))
            ->orderByDesc('recorded_at')
            ->paginate($limit);
    }

    /** Total válido por categoría en el rango (resumen del día y tope). */
    public function totalsByCategory(string $routeId, ?string $from, ?string $to): array
    {
        return $this->between($routeId, $from, $to)
            ->where('status', Expense::STATUS_VALID)
            ->groupBy('expense_category_id')
            ->selectRaw('expense_category_id, sum(amount) as amount, count(*) as count')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->expense_category_id => ['amount' => (int) $row->amount, 'count' => (int) $row->count]])
            ->all();
    }

    /** Lo que ya se gastó en la categoría ese día en la ruta (para el tope). */
    public function spentInCategory(string $routeId, string $categoryId, string $from, string $to): int
    {
        return (int) $this->between($routeId, $from, $to)
            ->where('status', Expense::STATUS_VALID)
            ->where('expense_category_id', $categoryId)
            ->sum('amount');
    }

    /** @param  array<int, array{payment_method_id:string, amount:int}>  $payments */
    public function record(array $attributes, array $payments = []): Expense
    {
        $expense = DB::transaction(function () use ($attributes, $payments) {
            $expense = $this->expense->newQuery()->create($attributes);
            $expense->payments()->createMany($payments);

            return $expense;
        });

        return $this->getById($expense->id);
    }

    public function void(Expense $expense, array $attributes): Expense
    {
        $expense->update($attributes);

        return $this->getById($expense->id);
    }

    private function between(string $routeId, ?string $from, ?string $to): Builder
    {
        return $this->expense->newQuery()
            ->where('collection_route_id', $routeId)
            ->when($from && $to, fn ($query) => $query->whereBetween('recorded_at', [$from, $to]));
    }
}
