<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Hora real de una acción que se hizo en el celular, quizá sin señal (`recorded_at`). Se acepta si no está más de 5 minutos
 * en el futuro ni tiene más de 7 días; si no, o si no se entiende, vale la hora del servidor. Siempre en UTC.
 */
class DeviceTime
{
    public const MAX_AHEAD_MINUTES = 5;

    public const MAX_AGE_DAYS = 7;

    public static function accept(?string $value, ?CarbonInterface $now = null): CarbonImmutable
    {
        $now = CarbonImmutable::instance($now ?? now())->utc();
        if ($value === null || trim($value) === '') {
            return $now;
        }

        try {
            $time = CarbonImmutable::parse($value)->utc();
        } catch (\Throwable) {
            return $now;
        }

        if ($time->greaterThan($now->addMinutes(self::MAX_AHEAD_MINUTES)) || $time->lessThan($now->subDays(self::MAX_AGE_DAYS))) {
            return $now;
        }

        return $time;
    }
}
