<?php

namespace Tests\Unit;

use App\Support\AuditTrail;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;

class AuditTrailTest extends TestCase
{
    /** Un modelo que ya estaba guardado con `before` y al que se le cambió `after` (como queda tras un update). */
    private function changed(array $before, array $after): Model
    {
        $model = new class extends Model
        {
            protected $guarded = [];

            protected $casts = ['is_active' => 'boolean'];
        };
        $model->setRawAttributes($before, true);
        $model->fill($after);
        $model->syncChanges();

        return $model;
    }

    public function test_cuenta_solo_lo_que_cambio_y_tiene_nombre(): void
    {
        $model = $this->changed(
            ['max_loan_amount' => 500000, 'is_active' => true, 'pay_score' => 'A', 'name' => 'Centro'],
            ['max_loan_amount' => 800000, 'is_active' => false, 'pay_score' => 'C', 'name' => 'Centro'],
        );
        $changes = AuditTrail::diff($model, ['max_loan_amount' => 'Tope por crédito', 'is_active' => 'Activa', 'name' => 'Nombre'], [
            'max_loan_amount' => fn ($value) => Money::format((int) $value),
            'is_active' => fn ($value) => AuditTrail::yesNo($value),
        ]);

        $this->assertSame(['max_loan_amount', 'is_active'], array_keys($changes));
        $this->assertSame('Tope por crédito', $changes['max_loan_amount']['label']);
        $this->assertSame('no', $changes['is_active']['to']);
        $this->assertStringContainsString('Tope por crédito: ', AuditTrail::describe($changes));
        $this->assertStringContainsString('→', AuditTrail::describe($changes));
    }

    public function test_un_cambio_que_se_ve_igual_no_cuenta(): void
    {
        $model = $this->changed(['default_interest' => 20], ['default_interest' => '20']);

        $this->assertSame([], AuditTrail::diff($model, ['default_interest' => 'Interés sugerido']));
    }

    public function test_muchos_cambios_se_resumen(): void
    {
        $changes = array_map(fn ($i) => ['label' => "Campo {$i}", 'from' => 'a', 'to' => 'b'], range(1, 5));

        $this->assertStringEndsWith('· y 2 más', AuditTrail::describe($changes));
    }
}
