<?php

namespace App\Http\Modules\Sync\Models;

use App\Http\Bases\BaseModel;

/**
 * Un comando que subió el celular, con su resultado final (applied | rejected). El id lo pone el celular y es la llave de
 * idempotencia: si vuelve a llegar se responde lo guardado sin aplicarlo otra vez. `retry` nunca se guarda.
 */
class SyncCommand extends BaseModel
{
    public const STATUS_APPLIED = 'applied';

    public const STATUS_DUPLICATE = 'duplicate';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RETRY = 'retry';

    protected $table = 'sync_commands';

    protected $fillable = ['id', 'user_id', 'type', 'entity_id', 'status', 'code', 'response', 'received_at'];

    protected $casts = [
        'code' => 'integer',
        'response' => 'array',
        'received_at' => 'datetime',
    ];
}
