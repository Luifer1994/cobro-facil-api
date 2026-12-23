<?php

namespace App\Http\Modules\Sync\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Sync\Models\SyncCommand;
use Illuminate\Support\Facades\DB;

/** Lo que ya subió cada celular, con su resultado: es la llave para no aplicar dos veces el mismo comando. */
class SyncCommandRepository extends BaseRepository
{
    public function __construct(protected SyncCommand $command)
    {
        parent::__construct($command);
    }

    public function getById(string $id): ?SyncCommand
    {
        return $this->command->newQuery()->where('id', $id)->first();
    }

    /** El cliente en que quedó uno registrado sin señal que ya existía con esa cédula; null si no se unió a otro. */
    public function mergedClientId(string $clientId): ?string
    {
        $stored = $this->command->newQuery()
            ->where('type', 'client.create')->where('entity_id', $clientId)->where('status', SyncCommand::STATUS_APPLIED)
            ->first();
        $realId = $stored?->response['data']['id'] ?? null;

        return $realId === $clientId ? null : $realId;
    }

    /** Guarda el resultado. Lo que ya se aplicó no baja a rechazado: el mismo comando pudo llegar dos veces a la vez. */
    public function remember(array $attributes): SyncCommand
    {
        return DB::transaction(function () use ($attributes) {
            $stored = $this->command->newQuery()->where('id', $attributes['id'])->lockForUpdate()->first();
            if ($stored?->status === SyncCommand::STATUS_APPLIED) {
                return $stored;
            }

            return $this->command->newQuery()->updateOrCreate(['id' => $attributes['id']], $attributes);
        });
    }
}
