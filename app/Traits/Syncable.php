<?php

namespace App\Traits;

use App\Http\Modules\Sync\Models\SyncDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tabla que baja al celular sin conexión. Cada insert o update toma `sync_version` de la secuencia global
 * `sync_version_seq`, y un borrado deja su rastro en `sync_deletions`: el pull pide "lo que cambió desde N".
 * Un cambio que no pasa por el modelo (cuotas, pagos de un crédito) sube la versión con `touchSync()`.
 */
trait Syncable
{
    public static function bootSyncable(): void
    {
        static::saving(function (Model $model) {
            if ($model->isDirty('sync_version') || ($model->exists && ! $model->isDirty())) {
                return;
            }
            $model->setAttribute('sync_version', self::nextSyncVersion());
        });

        static::deleted(function (Model $model) {
            SyncDeletion::query()->create([
                'table_name' => $model->getTable(),
                'record_id' => $model->getKey(),
                'collection_route_id' => $model->getTable() === 'collection_routes' ? $model->getKey() : $model->getAttribute('collection_route_id'),
                'sync_version' => self::nextSyncVersion(),
            ]);
        });
    }

    public function initializeSyncable(): void
    {
        $this->mergeCasts(['sync_version' => 'integer']);
    }

    public static function nextSyncVersion(): int
    {
        return (int) DB::selectOne("select nextval('sync_version_seq') as version")->version;
    }

    /** Nueva versión aunque no cambie nada propio: las cuotas y los pagos viajan dentro del crédito. */
    public function touchSync(): bool
    {
        $this->setAttribute('sync_version', self::nextSyncVersion());
        $this->setAttribute($this->getUpdatedAtColumn(), $this->freshTimestamp());

        return $this->save();
    }
}
