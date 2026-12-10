<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Payments\Requests\CreateVisitPaymentRequest;
use App\Http\Modules\Payments\Services\CreateVisitPaymentService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;

/** payment.no_pay → CreateVisitPaymentService ("no pagó"). */
class PaymentNoPayHandler extends CommandHandler
{
    public function __construct(private CreateVisitPaymentService $service) {}

    public function permission(): string
    {
        return 'payments-create';
    }

    public function request(): string
    {
        return CreateVisitPaymentRequest::class;
    }

    public function run(array $data, array $command): Result
    {
        return $this->service->execute($data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['visits' => $changes->visitsByIds([$command['entity_id']]), 'visit_notes' => $changes->visitNotesByIds(array_filter([$command['payload']['visit_note_id'] ?? null]))];
    }
}
