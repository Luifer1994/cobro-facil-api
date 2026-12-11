<?php

namespace App\Http\Modules\Loans\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\LoanCharges;
use App\Support\Money;
use App\Support\Result;

/**
 * Revisa las condiciones de un crédito nuevo, renovado o por aprobar y arma lo que se guarda.
 * Reglas: cliente sin bloqueo y sin otro crédito abierto en la ruta, frecuencia e interés permitidos por el negocio,
 * tope por crédito y tope de dinero en la calle de la ruta. Si pasa el tope de quien presta, queda por aprobar.
 * Se entrega el monto menos el saldo que se renueva y menos los cargos (seguro, papelería…), repartido en uno o varios medios.
 *
 * input: los términos del request + disbursements, charges (solo con loans-charges-edit), route_id, renewing (?Loan),
 * except_loan_id (?string) y approving (bool: usa los cargos y la entrega guardados).
 * data: ['attributes' => …, 'installments' => …, 'charges' => …, 'disbursements' => …, 'needs_approval' => bool]
 */
class PrepareLoanService extends BaseService
{
    private const TERMS = ['amount', 'interest_rate', 'installments_count', 'frequency', 'every_days', 'off_days', 'skip_holidays', 'rounding'];

    public function __construct(
        private LoanRepository $loanRepository,
        private ClientRepository $clientRepository,
        private CollectionRouteRepository $collectionRouteRepository,
        private PaymentMethodRepository $paymentMethodRepository,
        private BusinessSettingRepository $businessSettingRepository,
        private BuildLoanScheduleService $buildLoanScheduleService,
    ) {}

    public function execute(array $input): Result
    {
        try {
            $settings = $this->businessSettingRepository->current();
            $renewing = $input['renewing'] ?? null;
            $exceptLoanId = $input['except_loan_id'] ?? null;
            $user = auth()->user();

            $client = $this->clientRepository->getById($input['client_id']);
            if (! $client) {
                return Result::failure(error: 'No encontramos el cliente.', code: 404);
            }
            if ($client->is_blocked) {
                return Result::failure(error: "{$client->name} está bloqueado: no se le puede prestar.", code: 422);
            }

            $route = $this->collectionRouteRepository->getById($input['route_id']);
            if (! $route || ! $route->is_active) {
                return Result::failure(error: 'La ruta no está activa.', code: 422);
            }

            $open = $this->loanRepository->findOpenForClientInRoute($client->id, $route->id, array_filter([$renewing?->id, $exceptLoanId]));
            if ($open) {
                return Result::failure(error: "{$client->name} ya tiene el crédito {$open->code()} abierto en esta ruta. Renuévalo en vez de abrir otro.", code: 422);
            }

            $rule = $this->checkTerms($input, $settings, $user);
            if ($rule) {
                return Result::failure(error: $rule, code: 422);
            }

            $terms = array_intersect_key($input, array_flip(self::TERMS));
            $terms['start_date'] = BusinessDate::today();
            $built = $this->buildLoanScheduleService->execute($terms);
            if (! $built->isSuccess()) {
                return $built;
            }
            $schedule = $built->getData();

            $amount = $schedule['amount'];
            if ($route->max_loan_amount !== null && $amount > $route->max_loan_amount) {
                return Result::failure(error: 'El tope por crédito de la ruta '.$route->name.' es '.Money::format($route->max_loan_amount).'.', code: 422);
            }

            $renewalBalance = $renewing ? $renewing->statusOn(BusinessDate::today())['balance'] : 0;
            if ($renewing && $amount <= $renewalBalance) {
                return Result::failure(error: 'El nuevo monto tiene que ser mayor que el saldo que debe ('.Money::format($renewalBalance).').', code: 422);
            }

            $approving = (bool) ($input['approving'] ?? false);
            $ownCharges = $approving || (array_key_exists('charges', $input) && $user->can('loans-charges-edit'));
            $charges = LoanCharges::compute($ownCharges ? ($input['charges'] ?? []) : ($settings->loan_charges ?? []), $amount);
            $chargesTotal = array_sum(array_column($charges, 'amount'));
            $delivered = $amount - $renewalBalance - $chargesTotal;
            if ($delivered < 0 || (! $renewing && $delivered === 0)) {
                return Result::failure(
                    error: 'No queda nada para entregar: '.($renewing ? 'el saldo ('.Money::format($renewalBalance).') y ' : '').'los cargos ('.Money::format($chargesTotal).') se comen el monto.',
                    code: 422,
                );
            }

            $disbursements = $this->disbursements($input['disbursements'] ?? [], $delivered, $approving);
            if (is_string($disbursements)) {
                return Result::failure(error: $disbursements, code: 422);
            }

            if ($route->max_portfolio !== null) {
                $street = $this->loanRepository->portfolio($route->id, $exceptLoanId);
                $after = $street - $renewalBalance + $schedule['total'];
                if ($after > $route->max_portfolio) {
                    return Result::failure(
                        error: 'Con este crédito la ruta pasaría su tope de dinero en la calle ('.Money::format($route->max_portfolio).'). Hoy hay '.Money::format($street).' por cobrar.',
                        code: 422,
                    );
                }
            }

            $needsApproval = ! $approving
                && $user->loan_limit !== null
                && $amount > (int) $user->loan_limit
                && ! $user->can('loans-approve');

            return Result::success(data: [
                'needs_approval' => $needsApproval,
                'installments' => $schedule['installments'],
                'charges' => $charges,
                'disbursements' => $disbursements,
                'attributes' => [
                    'client_id' => $client->id,
                    'collection_route_id' => $route->id,
                    'status' => $needsApproval ? Loan::STATUS_PENDING : Loan::STATUS_ACTIVE,
                    'amount' => $amount,
                    'interest_rate' => $schedule['interest_rate'],
                    'total' => $schedule['total'],
                    'installment_amount' => $schedule['installment_amount'],
                    'installments_count' => count($schedule['installments']),
                    'frequency' => $schedule['frequency'],
                    'every_days' => $schedule['frequency'] === 'cada' ? (int) ($input['every_days'] ?? 2) : null,
                    'off_days' => array_values(array_map('intval', $input['off_days'] ?? [])),
                    'skip_holidays' => (bool) ($input['skip_holidays'] ?? true),
                    'rounding' => (int) ($input['rounding'] ?? $settings->rounding),
                    'start_date' => $schedule['start_date'],
                    'end_date' => $schedule['end_date'],
                    'renewed_from_id' => $renewing?->id,
                    'renewal_balance' => $renewalBalance,
                    'charges_total' => $chargesTotal,
                    'delivered_amount' => $delivered,
                ],
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos revisar el crédito.', message: $th->getMessage());
        }
    }

    /**
     * Partes de la entrega: medios activos y que sumen justo lo que se entrega. Al aprobar, si el saldo del anterior cambió,
     * la diferencia se ajusta en la primera parte.
     *
     * @return array<int, array{payment_method_id:string, amount:int}>|string el mensaje si no cuadra
     */
    private function disbursements(array $parts, int $delivered, bool $approving): array|string
    {
        $parts = array_values(array_filter(array_map(fn (array $part) => [
            'payment_method_id' => (string) $part['payment_method_id'],
            'amount' => (int) $part['amount'],
        ], $parts), fn (array $part) => $part['amount'] > 0));

        if ($delivered === 0) {
            return [];
        }
        if ($parts === []) {
            return 'Elige cómo entregas el dinero.';
        }

        // Se presta desde lo que tiene en sus manos (efectivo y sus cuentas); al aprobar, los medios son de quien lo creó.
        $active = $this->paymentMethodRepository->getActive()->pluck('id')->map(fn ($id) => (string) $id)->all();
        $userId = (string) auth()->id();
        $business = (bool) auth()->user()?->can('cash-settle');
        foreach ($parts as $part) {
            $usable = $approving ? in_array($part['payment_method_id'], $active, true) : $this->paymentMethodRepository->usableBy($part['payment_method_id'], $userId, 'spend', $business);
            if (! $usable) {
                return 'Uno de los medios de entrega no está activo o no es tuyo: entrega desde tu efectivo o tus cuentas.';
            }
        }

        $sum = array_sum(array_column($parts, 'amount'));
        if ($sum !== $delivered && $approving && $parts[0]['amount'] + $delivered - $sum > 0) {
            $parts[0]['amount'] += $delivered - $sum;
            $sum = $delivered;
        }
        if ($sum !== $delivered) {
            return 'La entrega suma '.Money::format($sum).' y lo que se entrega es '.Money::format($delivered).'.';
        }

        return $parts;
    }

    private function checkTerms(array $input, BusinessSetting $settings, $user): ?string
    {
        if (! in_array($input['frequency'], $settings->frequencies ?? [], true)) {
            return 'Esa frecuencia no está habilitada en la configuración del negocio.';
        }

        $options = array_map('floatval', $settings->interest_options ?? []);
        $canChange = $settings->collectors_can_change_interest || $user->can_change_interest || $user->can('loans-approve');
        if (! $canChange && ! in_array((float) $input['interest_rate'], $options, true)) {
            $labels = implode(', ', array_map(fn ($rate) => rtrim(rtrim(number_format($rate, 2, ',', ''), '0'), ',').' %', $options));

            return "Solo puedes prestar con el interés del negocio: {$labels}.";
        }

        return null;
    }
}
