<?php

namespace Tests\Postgres;

use App\Http\Modules\Clients\Requests\CreateClientRequest;
use App\Http\Modules\Expenses\Repositories\ExpenseCategoryRepository;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Http\Modules\Tenants\Models\Tenant;
use App\Http\Modules\Tenants\Repositories\TenantAmountRepository;
use App\Support\LoanCalculator;
use App\Support\PaymentAllocator;
use Illuminate\Support\Facades\Validator;

/** Un negocio fuera de Colombia: su celular, su documento y su plata en centavos, con las mismas cuentas. */
class CountryBusinessTest extends PostgresTestCase
{
    protected function tearDown(): void
    {
        tenancy()->tenant = null;
        tenancy()->initialized = false;
        parent::tearDown();
    }

    private function business(string $country, string $currency): void
    {
        tenancy()->tenant = new Tenant(['country' => $country, 'currency' => $currency]);
        tenancy()->initialized = true;
    }

    private function clientErrors(array $data): array
    {
        $request = CreateClientRequest::create('/', 'POST', $data);
        $request->setContainer(app())->setUserResolver(fn () => $this->user)->setRouteResolver(fn () => null);
        $rules = $request->rules();
        unset($rules['is_blocked']);

        return array_keys(Validator::make($data, $rules)->errors()->toArray());
    }

    public function test_cada_pais_pide_su_documento_y_su_celular(): void
    {
        $colombian = ['name' => 'Ana', 'document_number' => '1083456789', 'phone' => '3001234567'];
        $peruvian = ['name' => 'Ana', 'document_number' => '45678912', 'phone' => '912345678'];

        $this->assertSame([], $this->clientErrors($colombian));
        $this->assertSame(['phone'], $this->clientErrors($peruvian));
        $this->business('PE', 'PEN');
        $this->assertSame([], $this->clientErrors($peruvian));
        $this->assertSame(['phone'], $this->clientErrors($colombian));
    }

    public function test_un_credito_en_centavos_cuadra_hasta_el_ultimo_centavo(): void
    {
        $this->business('EC', 'USD');
        $plan = LoanCalculator::schedule(['amount' => 13_733, 'interest_rate' => 20, 'installments_count' => 23, 'frequency' => 'diario', 'off_days' => [0], 'rounding' => 5, 'skip_holidays' => false, 'start_date' => '2027-01-04'], []);
        $this->assertSame(16_480, array_sum(array_column($plan['installments'], 'amount')));

        $parts = PaymentAllocator::allocate($plan['installments'], 1_005, '2027-01-05', 'next');
        $this->assertSame(1_005, array_sum(array_column($parts, 'amount')));
    }

    public function test_solo_un_negocio_sin_movimientos_cambia_de_moneda(): void
    {
        $amounts = app(TenantAmountRepository::class);
        $this->assertFalse($amounts->hasActivity());

        app(ExpenseCategoryRepository::class)->ensureDefaults();
        BusinessSetting::query()->create(['rounding' => 100, 'late_fee' => 5000]);
        $this->route->update(['max_loan_amount' => 2_000_000]);
        $amounts->resetAmounts(5);
        $settings = BusinessSetting::query()->latest('created_at')->first();
        $this->assertSame([5, null, null], [(int) $settings->rounding, $settings->late_fee, $this->route->fresh()->max_loan_amount]);

        $this->client();
        $this->assertTrue($amounts->hasActivity());
        $this->assertSame(0, Loan::query()->count());
    }
}
