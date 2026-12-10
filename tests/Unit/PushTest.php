<?php

namespace Tests\Unit;

use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Notifications\LoanReviewedNotification;
use App\Http\Modules\Push\Factories\PushGatewayFactory;
use App\Http\Modules\Push\Gateways\NullPushGateway;
use App\Http\Modules\Push\Jobs\SendPushJob;
use App\Http\Modules\Push\Support\Push;
use App\Http\Modules\Push\Support\PushMessage;
use App\Http\Modules\Users\Models\User;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class PushTest extends TestCase
{
    private function message(): PushMessage
    {
        return new PushMessage('Crédito por aprobar', 'Ana quiere prestar $500.000', '/loans/l-1', 'loan-l-1');
    }

    private function loan(array $attributes): Loan
    {
        $loan = (new Loan)->forceFill(['id' => 'l-1', 'amount' => 500000, 'created_by' => 'u-1', ...$attributes]);
        $loan->setRelation('creator', (new User)->forceFill(['id' => 'u-1', 'name' => 'Ana', 'is_active' => true]));
        $loan->setRelation('client', null);

        return $loan;
    }

    public function test_sin_credenciales_no_envia_nada(): void
    {
        config(['services.firebase.credentials' => null]);

        $this->assertInstanceOf(NullPushGateway::class, PushGatewayFactory::make());
    }

    public function test_con_una_ruta_que_no_existe_se_apaga_en_vez_de_romper(): void
    {
        config(['services.firebase.credentials' => 'storage/firebase/no-existe.json']);

        $this->assertInstanceOf(NullPushGateway::class, PushGatewayFactory::make());
    }

    public function test_el_mensaje_viaja_por_la_cola_sin_perder_nada(): void
    {
        $this->assertEquals($this->message(), PushMessage::fromArray($this->message()->toArray()));
    }

    public function test_fuera_de_un_negocio_no_se_encola(): void
    {
        Bus::fake();

        Push::send((new User)->forceFill(['id' => 'u-1', 'is_active' => true]), $this->message());

        Bus::assertNotDispatched(SendPushJob::class);
    }

    public function test_el_aviso_de_revision_va_a_quien_lo_pidio_y_no_a_quien_lo_reviso(): void
    {
        $reviewedByOther = new LoanReviewedNotification($this->loan(['status' => Loan::STATUS_ACTIVE, 'reviewed_by' => 'u-2']));
        $reviewedBySelf = new LoanReviewedNotification($this->loan(['status' => Loan::STATUS_ACTIVE, 'reviewed_by' => 'u-1']));

        $this->assertSame(['u-1'], collect($reviewedByOther->recipients())->pluck('id')->all());
        $this->assertSame([], collect($reviewedBySelf->recipients())->all());
    }

    public function test_el_aviso_de_rechazo_lleva_el_motivo_y_abre_el_credito(): void
    {
        $message = (new LoanReviewedNotification($this->loan([
            'status' => Loan::STATUS_REJECTED,
            'rejection_reason' => 'Cliente con mora',
            'reviewed_by' => 'u-2',
        ])))->message();

        $this->assertStringContainsString('rechazado', $message->title);
        $this->assertStringContainsString('Cliente con mora', $message->body);
        $this->assertSame('/loans/l-1', $message->route);
    }
}
