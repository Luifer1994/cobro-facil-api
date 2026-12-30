<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Lo que la API pública trae mal o no trae, comparado con el calendario oficial de 2027 de cada país. Todo lo demás se usa
 * tal cual llega. Si la API lo corrige, el arreglo no estorba: agregar una fecha que ya está o quitar una que no, no hace nada.
 */
class HolidayFixes
{
    /** Los países donde la API manda el nombre en inglés. */
    private const NAMES = [
        "New Year's Day" => 'Año Nuevo', 'Maundy Thursday' => 'Jueves Santo', 'Holy Thursday' => 'Jueves Santo', 'Good Friday' => 'Viernes Santo',
        'Holy Saturday' => 'Sábado Santo', 'Easter Sunday' => 'Domingo de Resurrección', "International Workers' Day" => 'Día del Trabajo',
        'Labour Day' => 'Día del Trabajo', 'Army Day' => 'Día del Ejército', 'Independence Day' => 'Día de la Independencia', 'Revolution Day' => 'Día de la Revolución',
        "All Saints' Day" => 'Día de Todos los Santos', 'Christmas Eve' => 'Nochebuena', 'Christmas Day' => 'Navidad', "New Year's Eve" => 'Fin de Año',
        "America's Day" => 'Día de las Américas',
    ];

    /**
     * @param  array<int, array{date:string, name:string}>  $holidays
     * @return array<int, array{date:string, name:string}>
     */
    public static function apply(string $country, int $year, array $holidays): array
    {
        $days = array_map(fn (array $day) => ['date' => $day['date'], 'name' => self::NAMES[$day['name']] ?? $day['name']], $holidays);
        $easter = self::easter($year);

        $days = match ($country) {
            // Faltaba el Estado Plurinacional; Candelaria y la Revolución Agraria no son feriado nacional.
            'BO' => self::add(self::without($days, ["$year-02-02", "$year-08-02"]), "$year-01-22", 'Día del Estado Plurinacional'),
            // El carnaval llega como opcional, pero ese día el país está cerrado.
            'BR' => self::add(self::add($days, $easter->subDays(48)->toDateString(), 'Carnaval'), $easter->subDays(47)->toDateString(), 'Carnaval'),
            'CR' => self::add($days, "$year-08-31", 'Día de la Persona Negra y la Cultura Afrocostarricense'),
            'EC' => self::ecuador($days, $year),
            'GT' => self::moveToMonday($days, ["$year-06-30"], weekendToo: true),
            'HN' => self::honduras($days, $year),
            'UY' => self::moveToMonday($days, ["$year-04-19", "$year-05-18", "$year-10-12"]),
            'VE' => self::add(self::add($days, $easter->subDays(3)->toDateString(), 'Jueves Santo'), $easter->subDays(2)->toDateString(), 'Viernes Santo'),
            default => $days,
        };

        return collect($days)->unique('date')->sortBy('date')->values()->all();
    }

    private static function add(array $days, string $date, string $name): array
    {
        return in_array($date, array_column($days, 'date'), true) ? $days : [...$days, ['date' => $date, 'name' => $name]];
    }

    private static function without(array $days, array $dates): array
    {
        return array_values(array_filter($days, fn (array $day) => ! in_array($day['date'], $dates, true)));
    }

    /** Martes y miércoles pasan al lunes anterior; jueves y viernes, al siguiente (en Guatemala también sábado y domingo). */
    private static function moveToMonday(array $days, array $dates, bool $weekendToo = false): array
    {
        $count = array_count_values(array_column($days, 'date'));

        return array_map(function (array $day) use ($dates, $weekendToo, $count) {
            // Si ese día también es otro feriado (Semana Santa), se queda.
            if (! in_array($day['date'], $dates, true) || $count[$day['date']] > 1) {
                return $day;
            }
            $date = CarbonImmutable::parse($day['date']);
            $offset = match ($date->dayOfWeekIso) {
                2 => -1, 3 => -2, 4 => 4, 5 => 3, 6 => $weekendToo ? 2 : 0, 7 => $weekendToo ? 1 : 0, default => 0,
            };

            return [...$day, 'date' => $date->addDays($offset)->toDateString()];
        }, $days);
    }

    /** Difuntos (2 de noviembre) e Independencia de Cuenca (3): son dos días seguidos que se corren juntos. */
    private static function ecuador(array $days, int $year): array
    {
        $days = array_values(array_filter($days, fn (array $day) => ! str_starts_with($day['date'], "$year-11-")));
        [$souls, $cuenca] = match (CarbonImmutable::parse("$year-11-02")->dayOfWeekIso) {
            2, 5 => ['11-01', '11-02'],
            3, 7 => ['11-03', '11-04'],
            6 => ['11-01', '11-04'],
            default => ['11-02', '11-03'],
        };

        return self::add(self::add($days, "$year-$souls", 'Día de los Difuntos'), "$year-$cuenca", 'Independencia de Cuenca');
    }

    /** Los feriados del 3, 12 y 21 de octubre se juntan en la Semana Morazánica: del primer miércoles de octubre al sábado. */
    private static function honduras(array $days, int $year): array
    {
        $days = self::without($days, ["$year-10-03", "$year-10-12", "$year-10-21"]);
        $wednesday = CarbonImmutable::parse("$year-10-01");
        while ($wednesday->dayOfWeekIso !== 3) {
            $wednesday = $wednesday->addDay();
        }
        foreach (range(0, 3) as $offset) {
            $days = self::add($days, $wednesday->addDays($offset)->toDateString(), 'Semana Morazánica');
        }

        return $days;
    }

    /** Domingo de Pascua (calendario gregoriano). */
    private static function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;

        return CarbonImmutable::create($year, intdiv($n, 31), $n % 31 + 1);
    }
}
