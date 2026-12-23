<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Clients\Requests\SaveLocationClientRequest;
use App\Http\Modules\Clients\Services\SaveLocationClientService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Http\Modules\Sync\Support\ClientAliases;
use App\Support\Result;

/** client.locate → SaveLocationClientService: la casa del cliente que no tenía pin, guardada desde el cobro. */
class ClientLocateHandler extends CommandHandler
{
    public function __construct(private SaveLocationClientService $service, private ClientAliases $aliases) {}

    public function permission(): string
    {
        return 'clients-update|payments-create';
    }

    public function request(): string
    {
        return SaveLocationClientRequest::class;
    }

    public function prepare(array $command): array
    {
        return [...$command, 'entity_id' => $this->aliases->resolve($command['entity_id'])];
    }

    public function run(array $data, array $command): Result
    {
        return $this->service->execute($command['entity_id'], $data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['clients' => $changes->clientsByIds([$command['entity_id']])];
    }
}
