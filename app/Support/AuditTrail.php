<?php

namespace App\Support;

use App\Http\Modules\Audit\Models\AuditLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Escribe en la bitácora. Dos formas:
 * - sola, desde los modelos con el trait Auditable (cada modelo describe sus cambios en auditEvent());
 * - a mano, con record(), para lo que no es un cambio de un modelo (permisos de un rol, cobradores de una ruta, un lote
 *   que subió sin señal).
 * Se escribe después del commit (si la operación se deshace, no queda rastro falso) y nunca rompe la operación: si la
 * bitácora falla, queda en el log del servidor.
 */
class AuditTrail
{
    /** De dónde viene lo que se hace ahora: app · sync (subido sin señal) · system (tareas automáticas). */
    private static string $via = 'app';

    private static bool $muted = false;

    /** Corre `callback` marcando lo que pase como hecho sin señal (lo usa la subida de la bandeja). */
    public static function via(string $via, callable $callback): mixed
    {
        $before = self::$via;
        self::$via = $via;
        try {
            return $callback();
        } finally {
            self::$via = $before;
        }
    }

    /** Corre `callback` sin escribir en la bitácora (cargas de prueba, recálculos automáticos). */
    public static function muted(callable $callback): mixed
    {
        $before = self::$muted;
        self::$muted = true;
        try {
            return $callback();
        } finally {
            self::$muted = $before;
        }
    }

    /**
     * @param  array{category: string, action: string, summary: string, detail?: ?string, route_id?: ?string, changes?: ?array, occurred_at?: CarbonInterface|string|null}  $entry
     */
    public static function record(array $entry, ?Model $subject = null): void
    {
        if (self::$muted) {
            return;
        }
        $user = auth()->user();
        $via = app()->runningInConsole() && ! $user ? 'system' : self::$via;
        $row = [
            'user_id' => $user?->getKey(),
            'user_name' => $user?->name,
            'category' => $entry['category'],
            'action' => $entry['action'],
            'summary' => mb_substr($entry['summary'], 0, 255),
            'detail' => isset($entry['detail']) ? mb_substr($entry['detail'], 0, 500) : null,
            // La entrada puede apuntar a otra cosa que el modelo (el "no pagó" lleva al crédito).
            'subject_type' => $entry['subject_type'] ?? ($subject ? self::subjectType($subject) : null),
            'subject_id' => $entry['subject_id'] ?? $subject?->getKey(),
            'collection_route_id' => $entry['route_id'] ?? null,
            'changes' => $entry['changes'] ?? null,
            'via' => $via,
            'ip' => app()->runningInConsole() ? null : request()?->ip(),
            'occurred_at' => $entry['occurred_at'] ?? now(),
        ];

        DB::afterCommit(function () use ($row) {
            try {
                AuditLog::query()->create($row);
            } catch (\Throwable $th) {
                Log::error('Bitácora: no se pudo guardar '.$row['action'].': '.$th->getMessage());
            }
        });
    }

    /**
     * Lo que cambió entre lo que había y lo que quedó, solo de los campos con nombre (`labels`: campo => nombre).
     * `format`: campo => fn ($valor) => texto, para mostrar plata, sí/no, listas…
     *
     * @return array<string, array{label: string, from: mixed, to: mixed}>
     */
    public static function diff(Model $model, array $labels, array $format = []): array
    {
        $changes = [];
        foreach ($model->getChanges() as $field => $to) {
            if (! isset($labels[$field])) {
                continue;
            }
            $from = $model->getOriginal($field);
            $show = $format[$field] ?? fn ($value) => self::plain($value);
            $before = $show($from);
            $after = $show($model->getAttribute($field));
            if ($before === $after) {
                continue;
            }
            $changes[$field] = ['label' => $labels[$field], 'from' => $before, 'to' => $after];
        }

        return $changes;
    }

    /** "Interés sugerido: 20 % → 18 % · Días de mora: 3 → 4" */
    public static function describe(array $changes, int $max = 3): string
    {
        $parts = array_map(fn ($change) => "{$change['label']}: {$change['from']} → {$change['to']}", array_values($changes));
        $more = count($parts) - $max;

        return implode(' · ', array_slice($parts, 0, $max)).($more > 0 ? " · y {$more} más" : '');
    }

    public static function yesNo(mixed $value): string
    {
        return $value ? 'sí' : 'no';
    }

    private static function plain(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            is_bool($value) => self::yesNo($value),
            is_array($value) => implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $value)) ?: '—',
            default => (string) $value,
        };
    }

    private static function subjectType(Model $model): string
    {
        return method_exists($model, 'auditSubjectType') ? $model->auditSubjectType() : $model->getTable();
    }
}
