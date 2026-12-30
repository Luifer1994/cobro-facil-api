<?php

namespace App\Http\Modules\Sync\Handlers;

use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Clients\Requests\CreateClientRequest;
use App\Http\Modules\Clients\Resources\ClientResource;
use App\Http\Modules\Clients\Services\CreateClientService;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Http\Modules\Sync\Support\ClientAliases;
use App\Support\Country;
use App\Support\Result;

/**
 * client.create → CreateClientService, con las fotos. Si esa cédula ya es de la misma persona, no se rechaza (dejaría
 * trabado el crédito que se le hizo sin señal): queda con la ficha que ya existía, sin cambiarle nada.
 */
class ClientCreateHandler extends CommandHandler
{
    public function __construct(private CreateClientService $service, private ClientAliases $aliases) {}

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

    public function settled(array $command): ?Result
    {
        $owner = $this->aliases->owner($command);
        if (! $owner) {
            return null;
        }
        if (! $this->aliases->samePerson($owner, $command['payload'] ?? [])) {
            return Result::failure(error: ucfirst(Country::current()->documentName('ese'))." ya es de {$owner->name}. Si es la misma persona, corrige el nombre en su ficha y reintenta; si no, revisa ".Country::current()->documentName('el').'.', code: 409);
        }

        return Result::success(message: "{$owner->name} ya estaba registrado con ".Country::current()->documentName('ese').': quedó con su ficha.', data: (new ClientResource($owner))->resolve());
    }

    public function run(array $data, array $command): Result
    {
        return $this->service->execute($data);
    }

    public function changes(array $command, SyncChangeRepository $changes): array
    {
        return ['clients' => $changes->clientsByIds([$this->aliases->resolve($command['entity_id'])])];
    }
}
