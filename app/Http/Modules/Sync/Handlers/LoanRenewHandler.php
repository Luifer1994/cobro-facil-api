<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Loans\Requests\RenewLoanRequest;
use App\Http\Modules\Loans\Services\RenewLoanService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;

/** loan.renew → RenewLoanService. `previous_loan_id` es el crédito que se renueva. */
class LoanRenewHandler extends CommandHandler
{
    public function __construct(private RenewLoanService $service) {}

    public function permission(): string
    {
        return 'loans-renew';
    }

    public function request(): string
    {
        return RenewLoanRequest::class;
    }

    public function run(array $data, array $command): Result
    {
        $previous = (string) ($command['payload']['previous_loan_id'] ?? '');
        if ($previous === '') {
            return Result::failure(error: 'Falta el crédito que se renueva.', code: 422);
        }

        return $this->service->execute($previous, $data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['loans' => $changes->loansByIds([$command['entity_id'], $command['payload']['previous_loan_id'] ?? null])];
    }
}
