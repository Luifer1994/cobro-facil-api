<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Clients\Requests\CreateClientRequest;
use App\Http\Modules\Clients\Services\CreateClientService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Support\Result;

/** client.create → CreateClientService, con las fotos. */
class ClientCreateHandler extends CommandHandler
{
    public function __construct(private CreateClientService $service) {}

    public function permission(): string
    {
        return 'clients-create|loans-create';
    }

    public function request(): string
    {
        return CreateClientRequest::class;
    }

    public function files(): array
    {
        return Client::PHOTOS;
    }

    /** Si el mismo id llega otra vez, la cédula es la suya: que la regla de única la ignore. */
    public function routeId(array $command): ?string
    {
        return $command['entity_id'];
    }

    public function run(array $data, array $command): Result
    {
        return $this->service->execute($data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['clients' => $changes->clientsByIds([$command['entity_id']])];
    }
}
