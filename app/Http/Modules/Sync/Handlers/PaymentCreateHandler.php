<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Payments\Requests\CreatePaymentRequest;
use App\Http\Modules\Payments\Services\CreatePaymentService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;

/** payment.create → CreatePaymentService. Devuelve el pago y su crédito (las cuotas cambiaron). */
class PaymentCreateHandler extends CommandHandler
{
    public function __construct(private CreatePaymentService $service) {}

    public function permission(): string
    {
        return 'payments-create';
    }

    public function request(): string
    {
        return CreatePaymentRequest::class;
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
        return [
            'payments' => $changes->paymentsByIds([$command['entity_id']]),
            'loans' => $changes->loansByIds([$command['payload']['loan_id'] ?? null]),
        ];
    }
}
