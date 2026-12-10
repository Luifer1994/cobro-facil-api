<?php

namespace Tests\Unit;

use App\Support\LoanCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El plan de cuotas del servidor tiene que ser idéntico al del celular.
 * tests/Fixtures/loan_schedules.json sale de correr `schedule` y `status` de src/lib/loan/loan.js
 * con los mismos festivos. Si cambia el cálculo en la app, se regenera y esta prueba dice si PHP sigue igual.
 */
class LoanCalculatorTest extends TestCase
{
    public static function cases(): array
    {
        $fixture = self::fixture();

        return collect($fixture['cases'])
            ->mapWithKeys(fn ($case, $index) => ["caso {$index} ({$case['terms']['frequency']})" => [$case]])
            ->all();
    }

    #[DataProvider('cases')]
    public function test_el_plan_de_cuotas_es_igual_al_de_la_app(array $case): void
    {
        $schedule = LoanCalculator::schedule($case['terms'], self::holidays());

        $this->assertEquals($case['schedule'], $schedule);
    }

    #[DataProvider('cases')]
    public function test_el_estado_es_igual_al_de_la_app(array $case): void
    {
        $installments = collect($case['schedule']['installments'])
            ->map(fn ($installment, $index) => [...$installment, 'paid' => $case['status_paid'][$index]])
            ->all();

        $this->assertSame($case['status'], LoanCalculator::status($installments, $case['status_on'], 3));
    }

    public function test_el_ejemplo_de_la_documentacion(): void
    {
        $plan = LoanCalculator::schedule([
            'amount' => 1000000, 'interest_rate' => 20, 'installments_count' => 24, 'frequency' => 'diario',
            'off_days' => [0], 'start_date' => '2026-12-10',
        ], self::holidays());

        $this->assertSame(1200000, $plan['total']);
        $this->assertSame(50000, $plan['installment_amount']);
        $this->assertSame(['date' => '2026-12-13', 'reason' => 'Día sin cobro'], $plan['skipped'][0]);
    }

    private static function fixture(): array
    {
        return json_decode(file_get_contents(__DIR__.'/../Fixtures/loan_schedules.json'), true);
    }

    private static function holidays(): array
    {
        return collect(self::fixture()['holidays'])->flatten(1)->pluck('name', 'date')->all();
    }
}
