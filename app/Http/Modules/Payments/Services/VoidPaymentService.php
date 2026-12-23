<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Payments\Models\Payment;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Support\Result;

/** Anula un pago con su motivo: lo abonado vuelve a las cuotas. No se puede si el crédito ya se renovó. */
class VoidPaymentService extends BaseService
{
    public function __construct(private PaymentRepository $paymentRepository) {}

    public function execute(string $id, array $data): Result
    {
        try {
            $payment = $this->paymentRepository->getById($id);
            if (! $payment || $payment->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este pago en la ruta en la que trabajas.', code: 404);
            }
            if ($payment->status !== Payment::STATUS_VALID) {
                return Result::failure(error: 'Este pago ya está anulado.', code: 422);
            }
            if (! in_array($payment->loan->status, [Loan::STATUS_ACTIVE, Loan::STATUS_PAID], true)) {
                return Result::failure(error: "El crédito {$payment->loan->code()} ya se cerró o se renovó: este pago no se puede anular.", code: 422);
            }

            $voided = $this->paymentRepository->void($payment, [
                'status' => Payment::STATUS_VOIDED,
                'voided_by' => auth()->id(),
                'voided_at' => now(),
                'void_reason' => trim($data['reason']),
            ]);

            return Result::success(
                message: "Pago {$payment->receipt()} anulado: el saldo volvió al crédito.",
                data: (new PaymentResource($this->paymentRepository->getById($voided->id), receipt: true))->resolve(),
            );
        } catch (\DomainException $exception) {
            return Result::failure(error: $exception->getMessage(), code: 422);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos anular el pago.', message: $th->getMessage());
        }
    }
}
