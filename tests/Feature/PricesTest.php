<?php

namespace Tests\Feature;

use App\Http\Modules\Prices\Repositories\ExchangeRateRepository;
use App\Http\Modules\Prices\Services\SyncExchangeRatesService;
use App\Support\Country;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** El precio en la moneda de cada país: se convierte con el cambio guardado y nunca se queda sin él. */
class PricesTest extends TestCase
{
    private const RATES = [
        'ars' => 0.476903, 'bob' => 0.003418, 'brl' => 0.001662, 'clp' => 0.297783, 'crc' => 0.129789, 'usd' => 0.000293, 'gtq' => 0.002243, 'hnl' => 0.007859,
        'mxn' => 0.00582, 'nio' => 0.010776, 'pyg' => 1.81003, 'pen' => 0.001023, 'dop' => 0.017832, 'uyu' => 0.012103, 'ves' => 0.278145,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.central' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('central');
        $this->artisan('migrate', ['--database' => 'central', '--path' => 'database/migrations/2026_12_30_000002_create_exchange_rates_table.php', '--force' => true])->assertSuccessful();
        Sleep::fake();
    }

    private function sync(array $rates, string $date = '2026-12-30'): bool
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['date' => $date, 'cop' => $rates])]);

        return app(SyncExchangeRatesService::class)->execute()->isSuccess();
    }

    private function saved(string $currency): ?float
    {
        return app(ExchangeRateRepository::class)->getByBase('COP')->get($currency)?->rate;
    }

    public function test_los_18_paises_tienen_el_precio_en_su_moneda(): void
    {
        $this->assertTrue($this->sync(self::RATES));

        $data = $this->getJson('/api/public/prices')->assertOk()->json('data');
        $this->assertSame(['amount' => 80000, 'currency' => 'COP'], $data['base']);
        $this->assertSame('2026-12-30', $data['updated_at']);
        $this->assertSame(Country::codes(), array_keys($data['countries']));
        // En la unidad más pequeña de cada moneda: 8180 son 81,80 soles.
        $expected = ['CO' => [80000, 'COP'], 'PE' => [8180, 'PEN'], 'MX' => [46600, 'MXN'], 'AR' => [38200, 'ARS'], 'CL' => [23800, 'CLP'], 'PY' => [145000, 'PYG'], 'EC' => [2340, 'USD'], 'VE' => [2340, 'USD'], 'DO' => [143000, 'DOP']];
        foreach ($expected as $code => [$amount, $currency]) {
            $this->assertSame(['amount' => $amount, 'currency' => $currency], $data['countries'][$code], $code);
        }
    }

    public function test_sin_cambio_guardado_solo_sale_el_precio_en_pesos(): void
    {
        $this->assertSame(['CO'], array_keys($this->getJson('/api/public/prices')->assertOk()->json('data.countries')));
    }

    public function test_un_cambio_raro_o_que_falta_deja_el_anterior(): void
    {
        $this->sync(self::RATES);

        $this->assertFalse($this->sync([...self::RATES, 'pen' => 0.1, 'mxn' => 0, 'usd' => 0.0003], '2026-12-31'));
        $this->assertSame([0.001023, 0.00582, 0.0003], [$this->saved('PEN'), $this->saved('MXN'), $this->saved('USD')]);

        // Si pasan los días y sigue igual, era de verdad.
        $this->assertTrue($this->sync([...self::RATES, 'pen' => 0.1], '2027-01-08'));
        $this->assertSame(0.1, $this->saved('PEN'));
    }

    public function test_si_un_servidor_no_responde_se_usa_el_otro_y_si_fallan_los_dos_queda_lo_guardado(): void
    {
        Http::fake([
            'cdn.jsdelivr.net/*' => Http::response('', 503),
            'latest.currency-api.pages.dev/*' => Http::response(['date' => '2026-12-30', 'cop' => self::RATES]),
        ]);
        $this->artisan('prices:sync')->assertSuccessful();
        $this->assertSame(0.001023, $this->saved('PEN'));

        Http::swap(new Factory);
        Http::fake(['*' => Http::response('', 500)]);
        $this->artisan('prices:sync')->assertFailed();
        $this->assertSame(0.001023, $this->saved('PEN'));
    }
}
