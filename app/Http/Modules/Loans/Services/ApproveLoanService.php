<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Notifications\LoanReviewedNotification;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Push\Support\Push;
use App\Support\Result;

/**
 * Aprueba un crédito que pasó el tope de quien lo pidió. Las reglas se revisan otra vez (la ruta pudo llenarse mientras tanto)
 * y las cuotas se arman desde hoy, que es cuando de verdad se entrega el dinero.
 */
class ApproveLoanService extends BaseService
{
    private const TERMS = ['amount', 'interest_rate', 'installments_count', 'frequency', 'every_days', 'off_days', 'skip_holidays', 'rounding'];

    public function __construct(
        private LoanRepository $loanRepository,
        private PrepareLoanService $prepareLoanService,
    ) {}

    public function execute(string $id): Result
    {
        try {
            $loan = $this->loanRepository->getById($id);
            if (! $loan || $loan->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este crédito en la ruta en la que trabajas.', code: 404);
            }
            if ($loan->status !== Loan::STATUS_PENDING) {
                return Result::failure(error: 'Este crédito ya no está por aprobar.', code: 422);
            }

            $previous = $loan->renewed_from_id ? $this->loanRepository->getById($loan->renewed_from_id) : null;
            if ($previous && $previous->status !== Loan::STATUS_ACTIVE) {
                return Result::failure(error: "El crédito {$previous->code()} que se iba a renovar ya no está activo.", code: 422);
            }

            $prepared = $this->prepareLoanService->execute([
                ...collect($loan->only(self::TERMS))->all(),
                'charges' => $loan->charges->map(fn ($charge) => $charge->only(['name', 'type', 'value']))->all(),
                'disbursements' => $loan->disbursements->map(fn ($part) => $part->only(['payment_method_id', 'amount']))->all(),
                'client_id' => $loan->client_id,
                'route_id' => $loan->collection_route_id,
                'renewing' => $previous,
                'except_loan_id' => $loan->id,
                'approving' => true,
            ]);
            if (! $prepared->isSuccess()) {
                return $prepared;
            }

            $approved = $this->loanRepository->activate($loan, [
                ...$prepared->getData()['attributes'],
                'status' => Loan::STATUS_ACTIVE,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ], $prepared->getData(), $previous);

            Push::notify(new LoanReviewedNotification($approved));

            return Result::success(message: "Aprobado: {$approved->code()} ya se puede entregar.", data: ['id' => $approved->id, 'status' => $approved->status]);
        } catch (\DomainException $exception) {
            return Result::failure(error: $exception->getMessage(), code: 409);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos aprobar el crédito.', message: $th->getMessage());
        }
    }
}
