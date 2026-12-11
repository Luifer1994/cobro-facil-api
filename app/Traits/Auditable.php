<?php

namespace App\Traits;

use App\Support\AuditTrail;
use Illuminate\Database\Eloquent\Model;

/**
 * El modelo cuenta en la bitácora lo que le pasa. Cada modelo implementa
 * `auditEvent(string $event): ?array` ('created' | 'updated'): devuelve la entrada (category, action, summary, detail,
 * route_id, changes) o null si ese cambio no se cuenta (p. ej. el puntaje que se recalcula solo).
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        foreach (['created', 'updated'] as $event) {
            static::{$event}(function (Model $model) use ($event) {
                $entry = $model->auditEvent($event);
                if ($entry) {
                    AuditTrail::record($entry, $model);
                }
            });
        }
    }

    abstract public function auditEvent(string $event): ?array;
}
