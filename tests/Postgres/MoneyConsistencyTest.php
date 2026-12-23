<?php

namespace Tests\Postgres;

use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Services\CloseCashSessionService;
use App\Http\Modules\CashSessions\Services\TopUpCashSessionService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Payments\Models\Payment;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use Illuminate\Support\Str;

/**
 * Dos personas (o el mismo celular dos veces) sobre el mismo dinero. Cada prueba trabaja con el registro leído antes de que
 * el otro guardara, que es justo lo que pasa cuando dos solicitudes se cruzan.
 */
class MoneyConsistencyTest extends PostgresTestCase
{
    private function pay(Loan $loan, array $allocations, ?string $id = null): Payment
    {
        return app(PaymentRepository::class)->record($loan, [
            'id' => $id ?? (string) Str::uuid7(),
            'loan_id' => $loan->id,
            'client_id' => $loan->client_id,
            'collection_route_id' => $loan->collection_route_id,
            'payment_method_id' => $this->cash->id,
            'amount' => array_sum($allocations),
            'status' => Payment::STATUS_VALID,
            'collected_by' => $this->user->id,
            'recorded_at' => now(),
        ], $allocations);
    }

    private function paid(Loan $loan): int
    {
        return (int) $loan->installments()->sum('paid');
    }

    public function test_anular_dos_veces_el_mismo_pago_devuelve_la_plata_una_sola_vez(): void
    {
        $loan = $this->loanFor($this->client());
        $this->pay($loan, [1 => 25_000]);
        $payment = $this->pay($loan, [2 => 10_000]);
        $repository = app(PaymentRepository::class);
        [$first, $second] = [$repository->getById($payment->id), $repository->getById($payment->id)];
        $void = ['status' => Payment::STATUS_VOIDED, 'voided_by' => $this->user->id, 'voided_at' => now(), 'void_reason' => 'Error'];

        $repository->void($first, $void);
        try {
            $repository->void($second, $void);
            $this->fail('La segunda anulación tenía que fallar.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('ya está anulado', $exception->getMessage());
        }

        $this->assertSame(25_000, $this->paid($loan));
    }

    public function test_el_mismo_pago_reenviado_se_guarda_una_vez(): void
    {
        $loan = $this->loanFor($this->client());
        $id = (string) Str::uuid7();

        $this->pay($loan, [1 => 25_000], $id);
        $again = $this->pay($loan, [1 => 25_000], $id);

        $this->assertSame($id, $again->id);
        $this->assertSame(25_000, $this->paid($loan));
        $this->assertSame(1, Payment::query()->where('loan_id', $loan->id)->count());
    }

    public function test_pagar_todo_cierra_el_credito_y_anular_lo_vuelve_a_abrir(): void
    {
        $loan = $this->loanFor($this->client());
        $payment = $this->pay($loan, [1 => 25_000, 2 => 25_000, 3 => 25_000, 4 => 25_000]);
        $this->assertSame(Loan::STATUS_PAID, $loan->fresh()->status);

        app(PaymentRepository::class)->void($payment, ['status' => Payment::STATUS_VOIDED, 'voided_by' => $this->user->id, 'voided_at' => now(), 'void_reason' => 'Error']);

        $this->assertSame(Loan::STATUS_ACTIVE, $loan->fresh()->status);
        $this->assertSame(0, $this->paid($loan));
    }

    public function test_no_se_cobra_un_credito_que_se_renovo_mientras_tanto(): void
    {
        $client = $this->client();
        $loan = $this->loanFor($client);
        $stale = Loan::query()->find($loan->id);
        $this->loanFor($client, ['renewed_from_id' => $loan->id, 'renewal_balance' => 100_000], $loan);

        $this->expectException(\DomainException::class);
        $this->pay($stale, [1 => 25_000]);
    }

    public function test_no_se_renueva_con_un_saldo_viejo(): void
    {
        $client = $this->client();
        $loan = $this->loanFor($client);
        $stale = Loan::query()->find($loan->id);
        $this->pay($loan, [1 => 25_000]);

        $this->expectException(\DomainException::class);
        $this->loanFor($client, ['renewed_from_id' => $loan->id, 'renewal_balance' => 100_000], $stale);
    }

    public function test_un_cliente_no_queda_con_dos_creditos_abiertos_en_la_ruta(): void
    {
        $client = $this->client();
        $this->loanFor($client);

        $this->expectException(\DomainException::class);
        $this->loanFor($client);
    }

    public function test_un_credito_ya_aprobado_no_se_rechaza(): void
    {
        $loan = $this->loanFor($this->client(), ['status' => Loan::STATUS_PENDING]);
        $stale = Loan::query()->find($loan->id);
        $loan->update(['status' => Loan::STATUS_ACTIVE]);

        $this->expectException(\DomainException::class);
        app(LoanRepository::class)->reject($stale, ['status' => Loan::STATUS_REJECTED, 'rejection_reason' => 'No']);
    }

    public function test_la_caja_se_liquida_una_vez_y_despues_no_recibe_recargas(): void
    {
        $box = $this->openBox();
        $stale = app(CashSessionRepository::class)->getById($box->id);

        $this->assertTrue(app(TopUpCashSessionService::class)->execute($box->id, ['amount' => 50_000])->isSuccess());
        $closed = app(CloseCashSessionService::class)->execute($box->id, ['counted_cash' => 50_000]);
        $this->assertTrue($closed->isSuccess(), (string) $closed->getMessage());
        $this->assertSame(50_000, (int) $box->fresh()->expected_cash);

        $this->assertSame(422, app(CloseCashSessionService::class)->execute($box->id, ['counted_cash' => 0])->getCode());
        $this->assertSame(422, app(TopUpCashSessionService::class)->execute($box->id, ['amount' => 1_000])->getCode());
        $this->expectException(\DomainException::class);
        app(CashSessionRepository::class)->whileOpen($stale, fn () => $this->fail('No tenía que correr.'));
    }

    public function test_un_credito_aprobado_despues_sale_de_la_caja_del_dia_en_que_se_entrego(): void
    {
        $loan = $this->loanFor($this->client());
        Loan::query()->where('id', $loan->id)->update(['created_at' => now()->subDays(2), 'reviewed_at' => now()]);
        $totals = fn (string $from, string $to) => app(CashSessionRepository::class)->totals($this->user->id, $from, $to);

        $this->assertSame(0, $totals(now()->subDays(3)->toDateTimeString(), now()->subDay()->toDateTimeString())['lent_cash']);
        $today = $totals(now()->subHour()->toDateTimeString(), now()->addMinute()->toDateTimeString());
        $this->assertSame(100_000, $today['lent_cash']);
        $this->assertSame(1, $today['loans']);
    }
}
