<?php

namespace Tests\Unit;

use App\Http\Modules\Tenants\Models\Tenant;
use App\Support\BusinessDate;
use App\Support\Country;
use App\Support\DocumentNumber;
use App\Support\HolidayFixes;
use App\Support\LoginIdentifier;
use App\Support\Money;
use App\Support\NagerHolidayClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CountryTest extends TestCase
{
    protected function tearDown(): void
    {
        tenancy()->tenant = null;
        tenancy()->initialized = false;
        parent::tearDown();
    }

    private function openTenant(array $attributes): void
    {
        tenancy()->tenant = new Tenant($attributes);
        tenancy()->initialized = true;
    }

    public function test_colombia_sigue_igual_que_antes(): void
    {
        foreach ([null, ['country' => 'CO'], ['name' => 'Sin país guardado']] as $tenant) {
            if ($tenant) {
                $this->openTenant($tenant);
            }
            $country = Country::current();
            $this->assertSame(['CO', 'COP'], [$country->code, $country->currency]);
            $this->assertSame('digits:10', $country->phoneRule());
            $this->assertSame('regex:/^\d{5,10}$/', $country->documentRule());
            $this->assertSame('La cédula lleva solo números (entre 5 y 10).', $country->documentMessage());
            $this->assertSame([[100, 500, 1000], 100, 1000, 100], [$country->money()['roundings'], $country->money()['rounding'], $country->money()['min_loan'], $country->money()['min_amount']]);
            $this->assertSame('America/Bogota', BusinessDate::timezone());
            $this->assertSame('$ 1.500.000', Money::format(1500000));
            $this->assertSame('$ -500', Money::format(-500));
            $this->assertSame('$ 0', Money::format(0));
            $this->assertSame('1083456789', $country->cleanDocument('1.083.456.789'));
        }
        $this->assertSame(['NIT', 'CC', 'CE'], DocumentNumber::types(Country::of('CO')));
    }

    public function test_la_tabla_esta_completa_en_los_18_paises(): void
    {
        $this->assertCount(18, Country::codes());
        foreach (Country::codes() as $code) {
            $country = Country::of($code);
            $this->assertMatchesRegularExpression('/'.$country->document()['pattern'].'/', $country->document()['example'], $code);
            foreach ($country->businessDocuments() as $type => $document) {
                $this->assertLessThanOrEqual(5, strlen($type));
                $this->assertMatchesRegularExpression('/'.$document['pattern'].'/u', $document['example'], "$code $type");
            }
            foreach ($country->timezones() as $timezone) {
                $this->assertContains($timezone, \DateTimeZone::listIdentifiers(), $timezone);
            }
            foreach ($country->currencies() as $currency) {
                $money = Country::of($code, $currency)->money();
                $this->assertContains($money['rounding'], $money['roundings'], $currency);
                $this->assertContains($money['locale'], ['es-CO', 'es-MX']);
            }
        }
    }

    public function test_la_plata_se_escribe_en_la_moneda_del_negocio(): void
    {
        $this->assertSame('$ 5.50', Money::format(550, Country::of('EC')));
        $this->assertSame('$ 1,200', Money::format(120000, Country::of('EC')));
        $this->assertSame('S/ 1,234.05', Money::format(123405, Country::of('PE')));
        $this->assertSame('Bs 1.234,50', Money::format(123450, Country::of('BO')));
        $this->assertSame('₲ 1.500.000', Money::format(1500000, Country::of('PY')));
        $this->assertSame('Bs 10', Money::format(1000, Country::of('VE', 'VES')));
        // Una moneda que no es del país no se acepta.
        $this->assertSame('USD', Country::of('EC', 'COP')->currency);
    }

    public function test_el_dia_del_negocio_es_el_de_su_zona_horaria(): void
    {
        $moment = CarbonImmutable::parse('2027-01-05T03:30:00Z');
        $this->assertSame('2027-01-04', BusinessDate::of($moment));
        $this->openTenant(['country' => 'BR', 'timezone' => 'America/Sao_Paulo']);
        $this->assertSame('2027-01-05', BusinessDate::of($moment));
        $this->assertSame(['2027-01-05 03:00:00', '2027-01-06 02:59:59'], BusinessDate::range('2027-01-05'));
        // Chile cambia de hora a la medianoche del 5 de septiembre de 2027: ese día empieza a la 1 a. m. y dura 23 horas.
        $this->openTenant(['country' => 'CL', 'timezone' => 'America/Santiago']);
        [$from, $to] = BusinessDate::range('2027-09-05');
        $this->assertSame(23, (int) round(CarbonImmutable::parse($from)->diffInHours(CarbonImmutable::parse($to))));
    }

    public function test_el_celular_se_reconoce_con_indicativo_sin_el_y_con_el_cero(): void
    {
        foreach ([
            '3001234567' => '3001234567', '+57 300 123 4567' => '3001234567', '573001234567' => '3001234567',
            '0991234567' => '991234567', '+593 99 123 4567' => '991234567', '+593 099 123 4567' => '991234567',
            '9999-8888' => '99998888', '+504 9999-8888' => '99998888', '+54 9 11 2345 6789' => '1123456789', '+54 11 2345 6789' => '1123456789',
            '+55 11 98765-4321' => '11987654321', '0412-1234567' => '4121234567', '+1 809 123 4567' => '8091234567',
        ] as $written => $stored) {
            [$column, $values] = LoginIdentifier::parse((string) $written);
            $this->assertSame('phone', $column, $written);
            $this->assertContains($stored, $values, $written);
        }
        $this->assertSame(['phone', ['3001234567']], LoginIdentifier::parse('300 123 4567'));
        $this->assertSame(['email', ['ana@correo.com']], LoginIdentifier::parse(' Ana@Correo.com '));
        $this->assertSame(['email', ['juan3001234567@correo.com']], LoginIdentifier::parse('juan3001234567@correo.com'));
    }

    public function test_los_festivos_que_la_api_trae_mal_se_corrigen(): void
    {
        $dates = fn (string $country, int $year, array $days) => array_column(HolidayFixes::apply($country, $year, array_map(fn ($day) => ['date' => "$year-$day", 'name' => 'x'], $days)), 'date');

        $this->assertSame(['2027-01-22'], $dates('BO', 2027, ['02-02', '08-02']));
        $this->assertSame(['2027-06-28'], $dates('GT', 2027, ['06-30']));
        $this->assertSame(['2026-06-29'], $dates('GT', 2026, ['06-30']));
        $this->assertSame(['2027-10-06', '2027-10-07', '2027-10-08', '2027-10-09'], $dates('HN', 2027, ['10-03', '10-12', '10-21']));
        $this->assertSame(['2027-05-17', '2027-10-11'], $dates('UY', 2027, ['05-18', '10-12']));
        $this->assertSame(['2027-11-01', '2027-11-02'], $dates('EC', 2027, ['11-01', '11-05']));
        $this->assertSame(['2026-11-02', '2026-11-03'], $dates('EC', 2026, ['11-02']));
        $this->assertSame(['2027-03-25', '2027-03-26'], $dates('VE', 2027, []));
        $this->assertSame(['2027-02-08', '2027-02-09'], $dates('BR', 2027, []));
        $this->assertSame(['2027-08-31'], $dates('CR', 2027, []));
        // En 2030 el 19 de abril cae Viernes Santo en Uruguay: no se corre.
        $this->assertSame(['2030-04-19'], $dates('UY', 2030, ['04-19', '04-19']));
        // Colombia pasa sin tocar.
        $this->assertSame([['date' => '2027-01-11', 'name' => 'Día de los Reyes Magos']], HolidayFixes::apply('CO', 2027, [['date' => '2027-01-11', 'name' => 'Día de los Reyes Magos']]));
    }

    public function test_solo_cuentan_los_festivos_de_todo_el_pais(): void
    {
        Http::fake(['date.nager.at/*' => Http::response([
            ['date' => '2027-01-01', 'localName' => "New Year's Day", 'name' => "New Year's Day", 'global' => true, 'types' => ['Public']],
            ['date' => '2027-08-03', 'localName' => 'Fiestas Agostinas', 'name' => 'x', 'global' => false, 'types' => ['Public']],
            ['date' => '2027-10-12', 'localName' => 'Conmemoración', 'name' => 'x', 'global' => true, 'types' => ['Observance']],
        ])]);
        $this->assertSame([['date' => '2027-01-01', 'name' => 'Año Nuevo']], (new NagerHolidayClient)->fetch(2027, 'SV'));
    }
}
