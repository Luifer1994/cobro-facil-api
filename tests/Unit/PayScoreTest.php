<?php

namespace Tests\Unit;

use App\Support\PayScore;
use PHPUnit\Framework\TestCase;

class PayScoreTest extends TestCase
{
    private const TODAY = '2026-12-10';

    /** Una cuota de 10.000 que vence `due`, con lo pagado y cuándo se terminó de pagar (hora de Colombia, mediodía). */
    private function row(string $due, int $paid = 0, ?string $coveredOn = null, string $status = 'active', string $loan = 'L1'): object
    {
        return (object) ['loan_id' => $loan, 'loan_status' => $status, 'due_date' => $due, 'amount' => 10000, 'paid' => $paid, 'covered_at' => $coveredOn ? "{$coveredOn} 17:00:00" : null];
    }

    public function test_sin_cuotas_vencidas_no_hay_puntaje(): void
    {
        $result = PayScore::evaluate(collect([$this->row('2026-12-11'), $this->row('2026-12-12')]), self::TODAY, 3);

        $this->assertNull($result['score']);
        $this->assertNull($result['on_time_pct']);
    }

    public function test_siempre_a_tiempo_es_a(): void
    {
        $rows = collect(['2026-12-07', '2026-12-08', '2026-12-09'])->map(fn ($day) => $this->row($day, 10000, $day));
        $result = PayScore::evaluate($rows, self::TODAY, 3);

        $this->assertSame('A', $result['score']);
        $this->assertSame(100, $result['on_time_pct']);
        $this->assertSame(0, $result['max_days_late']);
    }

    public function test_pagar_tarde_cuenta_los_dias_de_atraso(): void
    {
        $rows = collect([
            $this->row('2026-12-01', 10000, '2026-12-01'),
            $this->row('2026-12-02', 10000, '2026-12-02'),
            $this->row('2026-12-03', 10000, '2026-12-03'),
            $this->row('2026-12-04', 10000, '2026-12-06'),
        ]);
        $result = PayScore::evaluate($rows, self::TODAY, 3);

        $this->assertSame(75, $result['on_time_pct']);
        $this->assertSame('B', $result['score']);
        $this->assertSame(2, $result['max_days_late']);
        $this->assertSame(['on_time' => 3, 'late' => 1, 'overdue' => 0], $result['installments']);
    }

    public function test_cuotas_vencidas_sin_pagar_y_en_mora_bajan_el_puntaje(): void
    {
        $rows = collect([
            $this->row('2026-12-01', 10000, '2026-12-01'),
            $this->row('2026-12-02', 10000, '2026-12-02'),
            $this->row('2026-12-03', 10000, '2026-12-03'),
            $this->row('2026-12-04', 10000, '2026-12-04'),
            $this->row('2026-12-05', 10000, '2026-12-05'),
            $this->row('2026-12-06', 10000, '2026-12-06'),
            $this->row('2026-12-07'),
            $this->row('2026-12-08'),
            $this->row('2026-12-09'),
            $this->row('2026-12-10'),
        ]);
        $result = PayScore::evaluate($rows, self::TODAY, 2);

        $this->assertSame(['on_time' => 6, 'late' => 0, 'overdue' => 3], $result['installments']);
        $this->assertTrue($result['in_mora']);
        // 67 % a tiempo es C, y en mora baja a D.
        $this->assertSame('D', $result['score']);
        $this->assertSame(3, $result['max_days_late']);
    }

    public function test_lo_que_salda_una_renovacion_no_cuenta_como_vencido(): void
    {
        $rows = collect([
            $this->row('2026-12-01', 10000, '2026-12-01', 'renewed'),
            $this->row('2026-12-02', 0, null, 'renewed'),
            $this->row('2026-12-03', 0, null, 'renewed'),
        ]);
        $result = PayScore::evaluate($rows, self::TODAY, 3);

        $this->assertSame(['on_time' => 1, 'late' => 0, 'overdue' => 0], $result['installments']);
        $this->assertSame('A', $result['score']);
    }

    public function test_un_atraso_muy_largo_baja_un_punto(): void
    {
        $rows = collect(range(1, 9))->map(fn ($day) => $this->row(sprintf('2026-11-%02d', $day), 10000, sprintf('2026-11-%02d', $day)))
            ->push($this->row('2026-11-10', 10000, '2026-11-30'));
        $result = PayScore::evaluate($rows, self::TODAY, 3);

        $this->assertSame(90, $result['on_time_pct']);
        $this->assertSame(20, $result['max_days_late']);
        $this->assertSame('B', $result['score']);
    }
}
