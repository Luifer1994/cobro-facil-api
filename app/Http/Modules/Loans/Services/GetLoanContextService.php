<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\Result;

/**
 * Lo que necesita la pantalla de prestar: reglas del negocio, topes de la ruta activa (y lo que ya hay en la calle),
 * el tope de quien presta y los medios para entregar el dinero.
 */
class GetLoanContextService extends BaseService
{
    public function __construct(
        private BusinessSettingRepository $businessSettingRepository,
        private CollectionRouteRepository $collectionRouteRepository,
        private LoanRepository $loanRepository,
        private PaymentMethodRepository $paymentMethodRepository,
    ) {}

    public function execute(): Result
    {
        try {
            $settings = $this->businessSettingRepository->current();
            $route = $this->collectionRouteRepository->getById(app('active_route_id'));
            $user = auth()->user();
            $canApprove = $user->can('loans-approve');

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: [
                'settings' => [
                    'interest_options' => $settings->interest_options,
                    'default_interest' => $settings->default_interest,
                    'frequencies' => $settings->frequencies,
                    'off_days' => $settings->off_days,
                    'skip_holidays' => $settings->skip_holidays,
                    'rounding' => $settings->rounding,
                    'overdue_after' => $settings->overdue_after,
                    'show_monthly_rate' => $settings->show_monthly_rate,
                    'loan_charges' => $settings->loan_charges ?? [],
                ],
                'route' => [
                    'id' => $route->id,
                    'name' => $route->name,
                    'color' => $route->color,
                    'max_loan_amount' => $route->max_loan_amount,
                    'max_portfolio' => $route->max_portfolio,
                    'portfolio' => $this->loanRepository->portfolio($route->id),
                ],
                'lender' => [
                    'name' => $user->name,
                    'loan_limit' => $canApprove ? null : $user->loan_limit,
                    'can_change_interest' => $settings->collectors_can_change_interest || $user->can_change_interest || $canApprove,
                    'can_edit_charges' => $user->can('loans-charges-edit'),
                ],
                // Se entrega desde lo que tiene en sus manos: efectivo y sus cuentas.
                'payment_methods' => $this->paymentMethodRepository->usableFor((string) $user->id, 'spend', $user->can('cash-settle'))->map(fn ($method) => [
                    'id' => $method->id,
                    'name' => $method->name,
                    'is_system' => $method->is_system,
                    'kind' => $method->is_system ? 'cash' : ($method->owner_id ? 'personal' : 'business'),
                    'logo_url' => $method->logo_url,
                ])->values(),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
