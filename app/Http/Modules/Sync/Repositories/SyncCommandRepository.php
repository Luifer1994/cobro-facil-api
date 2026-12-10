<?php

namespace App\Http\Modules\Sync\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Sync\Models\SyncCommand;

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

    public function remember(array $attributes): SyncCommand
    {
        return $this->command->newQuery()->updateOrCreate(['id' => $attributes['id']], $attributes);
    }
}
