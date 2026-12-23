<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Notifications\LoanReviewedNotification;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Push\Support\Push;
use App\Support\Result;

/** Rechaza un crédito por aprobar. Queda guardado con el motivo; no se borra. */
class RejectLoanService extends BaseService
{
    public function __construct(private LoanRepository $loanRepository) {}

    public function execute(string $id, array $data): Result
    {
        try {
            $loan = $this->loanRepository->getById($id);
            if (! $loan || $loan->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este crédito en la ruta en la que trabajas.', code: 404);
            }
            if ($loan->status !== Loan::STATUS_PENDING) {
                return Result::failure(error: 'Este crédito ya no está por aprobar.', code: 422);
            }

            $rejected = $this->loanRepository->reject($loan, [
                'status' => Loan::STATUS_REJECTED,
                'rejection_reason' => trim($data['reason']),
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'closed_at' => now(),
            ]);

            Push::notify(new LoanReviewedNotification($rejected));

            return Result::success(message: "Crédito {$loan->code()} rechazado.", data: ['id' => $loan->id, 'status' => Loan::STATUS_REJECTED]);
        } catch (\DomainException $exception) {
            return Result::failure(error: $exception->getMessage(), code: 409);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos rechazar el crédito.', message: $th->getMessage());
        }
    }
}
