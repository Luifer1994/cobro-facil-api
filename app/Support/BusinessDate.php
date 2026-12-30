<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** El día del negocio va en la hora de su país aunque el servidor corra en UTC (a las 8 p. m. en Bogotá ya es mañana en UTC). */
class BusinessDate
{
    public const DEFAULT_TIMEZONE = 'America/Bogota';

    /** La zona horaria del negocio abierto; en la plataforma, la de Colombia. */
    public static function timezone(): string
    {
        $timezone = tenancy()->initialized ? tenancy()->tenant?->timezone : null;

        return $timezone ?: self::DEFAULT_TIMEZONE;
    }

    public static function today(): string
    {
        return CarbonImmutable::now(self::timezone())->toDateString();
    }

    /** El día del negocio de un instante (p. ej. la hora real de un cobro hecho sin señal). */
    public static function of(CarbonInterface $moment): string
    {
        return CarbonImmutable::instance($moment)->setTimezone(self::timezone())->toDateString();
    }

    /** Inicio y fin de un día del negocio en UTC, para filtrar marcas de tiempo (`recorded_at`). */
    public static function range(string $date): array
    {
        $day = CarbonImmutable::parse($date, self::timezone());

        return [$day->startOfDay()->utc()->toDateTimeString(), $day->endOfDay()->utc()->toDateTimeString()];
    }
}
