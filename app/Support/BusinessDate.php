<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** El día del negocio va en hora de Colombia aunque el servidor corra en UTC (a las 8 p. m. en Bogotá ya es mañana en UTC). */
class BusinessDate
{
    public const TIMEZONE = 'America/Bogota';

    public static function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }

    /** Inicio y fin de un día del negocio en UTC, para filtrar marcas de tiempo (`recorded_at`). */
    public static function range(string $date): array
    {
        $day = CarbonImmutable::parse($date, self::TIMEZONE);

        return [$day->startOfDay()->utc()->toDateTimeString(), $day->endOfDay()->utc()->toDateTimeString()];
    }
}
