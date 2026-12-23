<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Services\EnsureCashOpenService;
use App\Http\Modules\Loans\Notifications\LoanPendingApprovalNotification;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Push\Support\Push;
use App\Support\DeviceTime;
use App\Support\Result;

/** Presta en la ruta activa. Si pasa el tope de quien presta queda por aprobar y todavía no se entrega. */
class CreateLoanService extends BaseService
{
    public function __construct(
        private LoanRepository $loanRepository,
        private PrepareLoanService $prepareLoanService,
        private EnsureCashOpenService $ensureCashOpenService,
    ) {}

    public function execute(array $data): Result
    {
        try {
            if (! empty($data['id']) && ($existing = $this->loanRepository->getById($data['id']))) {
                return Result::success(message: 'Este crédito ya estaba registrado.', data: ['id' => $existing->id, 'code' => $existing->code(), 'status' => $existing->status]);
            }

            $cash = $this->ensureCashOpenService->execute(DeviceTime::accept($data['recorded_at'] ?? null));
            if (! $cash->isSuccess()) {
                return $cash;
            }

            $prepared = $this->prepareLoanService->execute([...$data, 'route_id' => app('active_route_id')]);
            if (! $prepared->isSuccess()) {
                return $prepared;
            }

            ['attributes' => $attributes, 'needs_approval' => $needsApproval] = $prepared->getData();
            $loan = $this->loanRepository->createWithInstallments([...$attributes, ...$this->deviceId($data), 'created_by' => auth()->id()], $prepared->getData());

            if ($needsApproval) {
                Push::notify(new LoanPendingApprovalNotification($loan));
            }

            return Result::success(
                message: $needsApproval ? "Crédito {$loan->code()} enviado a aprobación: pasa tu tope por préstamo." : "Crédito {$loan->code()} creado.",
                data: ['id' => $loan->id, 'code' => $loan->code(), 'status' => $loan->status],
                code: 201,
            );
        } catch (\DomainException $exception) {
            return Result::failure(error: $exception->getMessage(), code: 409);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }

    /** El id del celular, si lo mandó. */
    private function deviceId(array $data): array
    {
        return empty($data['id']) ? [] : ['id' => $data['id']];
    }
}
