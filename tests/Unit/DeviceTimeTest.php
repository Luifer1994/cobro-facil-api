<?php

namespace Tests\Unit;

use App\Support\BusinessDate;
use App\Support\DeviceTime;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/** La hora real de lo que se hizo sin señal: se acepta dentro de la ventana, si no vale la del servidor. */
class DeviceTimeTest extends TestCase
{
    private CarbonImmutable $now;

    protected function setUp(): void
    {
        $this->now = CarbonImmutable::parse('2026-12-10T15:00:00Z');
    }

    public function test_acepta_la_hora_del_celular_de_hace_unas_horas(): void
    {
        $this->assertSame('2026-12-10T09:12:00+00:00', DeviceTime::accept('2026-12-10T04:12:00-05:00', $this->now)->toIso8601String());
    }

    public function test_sin_hora_o_ilegible_vale_la_del_servidor(): void
    {
        $this->assertTrue(DeviceTime::accept(null, $this->now)->equalTo($this->now));
        $this->assertTrue(DeviceTime::accept('', $this->now)->equalTo($this->now));
        $this->assertTrue(DeviceTime::accept('ayer por la tarde', $this->now)->equalTo($this->now));
    }

    public function test_hasta_cinco_minutos_en_el_futuro(): void
    {
        $this->assertTrue(DeviceTime::accept('2026-12-10T15:04:00Z', $this->now)->equalTo(CarbonImmutable::parse('2026-12-10T15:04:00Z')));
        $this->assertTrue(DeviceTime::accept('2026-12-10T15:06:00Z', $this->now)->equalTo($this->now));
    }

    public function test_hasta_siete_dias_atras(): void
    {
        $this->assertTrue(DeviceTime::accept('2026-12-04T15:00:00Z', $this->now)->equalTo(CarbonImmutable::parse('2026-12-04T15:00:00Z')));
        $this->assertTrue(DeviceTime::accept('2026-12-02T15:00:00Z', $this->now)->equalTo($this->now));
    }

    public function test_el_dia_del_negocio_es_el_de_colombia(): void
    {
        // 9:30 p. m. en Bogotá ya es el día siguiente en UTC: el cobro cuenta para el día de Colombia.
        $this->assertSame('2026-12-10', BusinessDate::of(CarbonImmutable::parse('2026-12-11T02:30:00Z')));
    }
}
