<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Services\EnsureCashOpenService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Notifications\LoanPendingApprovalNotification;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Push\Support\Push;
use App\Support\DeviceTime;
use App\Support\Money;
use App\Support\Result;

/**
 * Nuevo crédito que descuenta el saldo del anterior: se entrega la diferencia y el anterior queda "Renovado".
 * Si el nuevo necesita aprobación, el anterior sigue activo hasta que lo aprueben.
 */
class RenewLoanService extends BaseService
{
    public function __construct(
        private LoanRepository $loanRepository,
        private PrepareLoanService $prepareLoanService,
        private EnsureCashOpenService $ensureCashOpenService,
    ) {}

    public function execute(string $id, array $data): Result
    {
        try {
            if (! empty($data['id']) && ($existing = $this->loanRepository->getById($data['id']))) {
                return Result::success(message: 'Esta renovación ya estaba registrada.', data: ['id' => $existing->id, 'code' => $existing->code(), 'status' => $existing->status]);
            }

            $previous = $this->loanRepository->getById($id);
            if (! $previous || $previous->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este crédito en la ruta en la que trabajas.', code: 404);
            }
            if ($previous->status !== Loan::STATUS_ACTIVE) {
                return Result::failure(error: 'Solo se renueva un crédito activo.', code: 422);
            }
            if ($previous->renewal) {
                return Result::failure(error: "Ya hay una renovación ({$previous->renewal->code()}) esperando aprobación.", code: 422);
            }

            $cash = $this->ensureCashOpenService->execute(DeviceTime::accept($data['recorded_at'] ?? null));
            if (! $cash->isSuccess()) {
                return $cash;
            }

            $prepared = $this->prepareLoanService->execute([
                ...$data,
                'client_id' => $previous->client_id,
                'route_id' => $previous->collection_route_id,
                'renewing' => $previous,
            ]);
            if (! $prepared->isSuccess()) {
                return $prepared;
            }

            ['attributes' => $attributes, 'needs_approval' => $needsApproval] = $prepared->getData();
            $loan = $this->loanRepository->createWithInstallments(
                [...$attributes, ...$this->deviceId($data), 'created_by' => auth()->id()],
                $prepared->getData(),
                $needsApproval ? null : $previous,
            );

            if ($needsApproval) {
                Push::notify(new LoanPendingApprovalNotification($loan));
            }

            return Result::success(
                message: $needsApproval
                    ? "Renovación {$loan->code()} enviada a aprobación."
                    : "Crédito renovado: {$loan->code()}. Entrega ".Money::format($loan->delivered_amount).'.',
                data: ['id' => $loan->id, 'code' => $loan->code(), 'status' => $loan->status],
                code: 201,
            );
        } catch (\DomainException $exception) {
            return Result::failure(error: $exception->getMessage(), code: 409);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos renovar el crédito.', message: $th->getMessage());
        }
    }

    /** El id del celular, si lo mandó. */
    private function deviceId(array $data): array
    {
        return empty($data['id']) ? [] : ['id' => $data['id']];
    }
}
