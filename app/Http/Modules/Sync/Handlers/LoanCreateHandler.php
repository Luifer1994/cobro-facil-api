<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Loans\Requests\CreateLoanRequest;
use App\Http\Modules\Loans\Services\CreateLoanService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;

/** loan.create → CreateLoanService (topes y aprobación los decide el servidor). */
class LoanCreateHandler extends CommandHandler
{
    public function __construct(private CreateLoanService $service) {}

    public function permission(): string
    {
        return 'loans-create';
    }

    public function request(): string
    {
        return CreateLoanRequest::class;
    }

    public function run(array $data, array $command): Result
    {
        return $this->service->execute($data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return [
            'loans' => $changes->loansByIds([$command['entity_id']]),
            'clients' => $changes->clientsByIds(array_filter([$command['payload']['client_id'] ?? null])),
        ];
    }
}
