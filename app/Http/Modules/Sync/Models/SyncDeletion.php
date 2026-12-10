<?php

namespace App\Http\Modules\Sync\Models;

use Illuminate\Database\Eloquent\Model;

/** Un registro borrado: el celular lo quita de su copia en el siguiente pull. */
class SyncDeletion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'sync_deletions';

    protected $fillable = ['table_name', 'record_id', 'collection_route_id', 'sync_version'];

    protected $casts = ['sync_version' => 'integer'];
}
