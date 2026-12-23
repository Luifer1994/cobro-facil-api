<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Clients\Requests\UpdateClientRequest;
use App\Http\Modules\Clients\Services\UpdateClientService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Http\Modules\Sync\Support\ClientAliases;
use App\Support\Result;

/** client.update → UpdateClientService. */
class ClientUpdateHandler extends CommandHandler
{
    public function __construct(private UpdateClientService $service, private ClientAliases $aliases) {}

    public function permission(): string
    {
        return 'clients-update';
    }

    public function request(): string
    {
        return UpdateClientRequest::class;
    }

    public function files(): array
    {
        return Client::PHOTOS;
    }

    public function routeId(array $command): ?string
    {
        return $command['entity_id'];
    }

    /** Lo que se editó sin señal sobre un registro que ya existía no pisa la ficha de siempre (la edición trae todos los campos). */
    public function settled(array $command): ?Result
    {
        return $this->aliases->resolve($command['entity_id']) === $command['entity_id']
            ? null
            : Result::success(message: 'Ese cliente ya estaba registrado: quedó con su ficha.');
    }

    public function run(array $data, array $command): Result
    {
        unset($data['id']);

        return $this->service->execute($command['entity_id'], $data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['clients' => $changes->clientsByIds([$this->aliases->resolve($command['entity_id'])])];
    }
}
