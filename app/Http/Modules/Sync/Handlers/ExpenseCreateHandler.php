<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Expenses\Requests\CreateExpenseRequest;
use App\Http\Modules\Expenses\Services\CreateExpenseService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;

/** expense.create → CreateExpenseService (tope diario y foto según la categoría). */
class ExpenseCreateHandler extends CommandHandler
{
    public function __construct(private CreateExpenseService $service) {}

    public function permission(): string
    {
        return 'expenses-create';
    }

    public function request(): string
    {
        return CreateExpenseRequest::class;
    }

    public function files(): array
    {
        return ['evidence'];
    }

    public function run(array $data, array $command): Result
    {
        return $this->service->execute($data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['expenses' => $changes->expensesByIds([$command['entity_id']])];
    }
}
