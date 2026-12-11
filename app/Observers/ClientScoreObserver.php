<?php

namespace App\Observers;

use App\Jobs\ScoreClientJob;
use Illuminate\Database\Eloquent\Model;

/**
 * Cuando cambia cómo va pagando un cliente, su puntaje se recalcula (después de que se guarde todo):
 * un pago nuevo o anulado, una visita de "no pagó" y un crédito que cambia de estado (aprobado, pagado, renovado).
 * Una carga masiva (el seeder de prueba) lo pausa con `paused()` y recalcula todo al final.
 */
class ClientScoreObserver
{
    private static bool $paused = false;

    /** Corre `callback` sin recalcular en cada cambio. */
    public static function paused(callable $callback): mixed
    {
        $before = self::$paused;
        self::$paused = true;
        try {
            return $callback();
        } finally {
            self::$paused = $before;
        }
    }

    public function saved(Model $model): void
    {
        $clientId = $model->getAttribute('client_id');
        if (self::$paused || ! $clientId || ! ($model->wasRecentlyCreated || $model->wasChanged('status'))) {
            return;
        }
        ScoreClientJob::dispatch($clientId)->afterCommit();
    }
}
