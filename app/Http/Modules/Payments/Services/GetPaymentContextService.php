<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Loans\Resources\LoanResource;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Http\Modules\Payments\Repositories\VisitNoteRepository;
use App\Http\Modules\Payments\Resources\VisitNoteResource;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\Result;

/** Lo que necesita la pantalla de cobrar: el crédito con sus cuotas, el pin de la casa, los medios y cómo se reparte. */
class GetPaymentContextService extends BaseService
{
    public function __construct(
        private LoanRepository $loanRepository,
        private PaymentMethodRepository $paymentMethodRepository,
        private BusinessSettingRepository $businessSettingRepository,
        private VisitNoteRepository $visitNoteRepository,
    ) {}

    public function execute(string $loanId): Result
    {
        try {
            $loan = $this->loanRepository->getById($loanId);
            if (! $loan || $loan->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este crédito en la ruta en la que trabajas.', code: 404);
            }
            if ($loan->status !== Loan::STATUS_ACTIVE) {
                return Result::failure(error: "El crédito {$loan->code()} no está activo: no se le puede cobrar.", code: 422);
            }
            $settings = $this->businessSettingRepository->current();

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: [
                'loan' => (new LoanResource($loan, $settings->overdue_after, withInstallments: true))->resolve(),
                'client_location' => $loan->client->latitude !== null
                    ? ['lat' => $loan->client->latitude, 'lng' => $loan->client->longitude]
                    : null,
                'settings' => [
                    'overpayment_mode' => $settings->overpayment_mode,
                    'overdue_after' => $settings->overdue_after,
                ],
                'payment_methods' => $this->paymentMethodRepository->usableFor((string) auth()->id(), 'collect')->map(fn ($method) => [
                    'id' => $method->id,
                    'name' => $method->name,
                    'is_system' => $method->is_system,
                    'kind' => $method->is_system ? 'cash' : ($method->owner_id ? 'personal' : 'business'),
                    'logo_url' => $method->logo_url,
                ])->values(),
                'no_pay_reasons' => collect(CollectionVisit::REASONS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
                'quick_notes' => $this->visitNoteRepository->getActive()->map(fn ($note) => (new VisitNoteResource($note))->resolve())->values(),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
