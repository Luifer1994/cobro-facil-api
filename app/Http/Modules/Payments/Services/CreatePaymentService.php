<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Services\EnsureCashOpenService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\Payments\Models\Payment;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Resources\PaymentResource;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\DeviceTime;
use App\Support\Money;
use App\Support\PaymentAllocator;
use App\Support\Result;
use App\Traits\CloudflareR2;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Registra un pago: valida el crédito (activo, de la ruta) y el medio, que no pase el saldo, lo reparte en las cuotas
 * (PaymentAllocator) y guarda la foto y la distancia a la casa. Si el mismo id ya llegó, devuelve ese pago.
 */
class CreatePaymentService extends BaseService
{
    use CloudflareR2;

    public function __construct(
        private PaymentRepository $paymentRepository,
        private LoanRepository $loanRepository,
        private PaymentMethodRepository $paymentMethodRepository,
        private BusinessSettingRepository $businessSettingRepository,
        private EnsureCashOpenService $ensureCashOpenService,
    ) {}

    public function execute(array $data): Result
    {
        $evidenceUrl = null;

        try {
            if (! empty($data['id']) && ($existing = $this->paymentRepository->getById($data['id']))) {
                return Result::success(message: 'Este pago ya estaba registrado.', data: (new PaymentResource($existing, receipt: true))->resolve());
            }

            $loan = $this->loanRepository->getById($data['loan_id']);
            if (! $loan || $loan->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este crédito en la ruta en la que trabajas.', code: 404);
            }
            if ($loan->status !== Loan::STATUS_ACTIVE) {
                return Result::failure(error: "El crédito {$loan->code()} no está activo: no se le puede cobrar.", code: 422);
            }
            // Efectivo, sus cuentas o las del negocio que tiene asignadas (o que no tienen a nadie asignado).
            if (! $this->paymentMethodRepository->usableBy((string) $data['payment_method_id'], (string) auth()->id(), 'collect')) {
                return Result::failure(error: 'Ese medio de pago no está activo o no lo tienes asignado.', code: 422);
            }

            // Un cobro hecho sin señal ayer se reparte como de ayer.
            $recordedAt = DeviceTime::accept($data['recorded_at'] ?? null);
            $cash = $this->ensureCashOpenService->execute($recordedAt);
            if (! $cash->isSuccess()) {
                return $cash;
            }
            $today = BusinessDate::of($recordedAt);
            $settings = $this->businessSettingRepository->current();
            $balance = $loan->statusOn($today, $settings->overdue_after)['balance'];
            $amount = (int) $data['amount'];
            if ($amount > $balance) {
                return Result::failure(error: 'Debe '.Money::format($balance).': no puede pagar más que el saldo.', code: 422);
            }

            $allocations = collect(PaymentAllocator::allocate($loan->installments, $amount, $today, $settings->overpayment_mode))
                ->mapWithKeys(fn ($row) => [$row['number'] => $row['amount']])
                ->all();

            $evidence = $data['evidence'] ?? null;
            if ($evidence instanceof UploadedFile) {
                $upload = $this->uploadOptimizedImageToR2($evidence, Payment::BUCKET_FOLDER, Payment::EVIDENCE_MAX_WIDTH, Payment::EVIDENCE_QUALITY);
                if (! $upload['success']) {
                    return Result::failure(error: 'No pudimos subir la foto. Intenta de nuevo.');
                }
                $evidenceUrl = $upload['url'];
            }

            $latitude = isset($data['latitude']) ? (float) $data['latitude'] : null;
            $longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;

            $payment = $this->paymentRepository->record($loan, [
                'id' => $data['id'] ?? (string) Str::uuid7(),
                'group_id' => $data['group_id'] ?? null,
                'loan_id' => $loan->id,
                'client_id' => $loan->client_id,
                'collection_route_id' => $loan->collection_route_id,
                'payment_method_id' => $data['payment_method_id'],
                'amount' => $amount,
                'status' => Payment::STATUS_VALID,
                'evidence_url' => $evidenceUrl,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'location_accuracy' => isset($data['location_accuracy']) ? (int) round($data['location_accuracy']) : null,
                'distance_meters' => PaymentAllocator::distance($latitude, $longitude, $loan->client->latitude, $loan->client->longitude),
                'note' => isset($data['note']) ? trim($data['note']) : null,
                'collected_by' => auth()->id(),
                'recorded_at' => $recordedAt,
            ], $allocations);
            // El mismo pago entró por otro envío mientras se subía la foto: queda la de ese.
            if ($evidenceUrl !== $payment->evidence_url) {
                $this->deleteUploaded($evidenceUrl);
            }

            return Result::success(
                message: 'Pago de '.Money::format($amount).' registrado.',
                data: (new PaymentResource($this->paymentRepository->getById($payment->id), receipt: true))->resolve(),
            );
        } catch (\DomainException $exception) {
            $this->deleteUploaded($evidenceUrl);

            return Result::failure(error: $exception->getMessage().' Vuelve a abrir el crédito.', code: 409);
        } catch (\Throwable $th) {
            $this->deleteUploaded($evidenceUrl);

            return Result::failure(error: 'No pudimos registrar el pago.', message: $th->getMessage());
        }
    }

    private function deleteUploaded(?string $url): void
    {
        if ($url) {
            $this->deleteFile($url);
        }
    }
}
