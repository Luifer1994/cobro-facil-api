<?php

namespace App\Http\Modules\Sync\Support;

use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Sync\Repositories\SyncCommandRepository;
use Illuminate\Support\Str;

/**
 * Un cliente registrado sin señal que ya existía (la oficina u otro cobrador ya lo tenía con esa cédula): se usa la ficha
 * de siempre y lo que el celular hizo con su id propio (prestarle, marcar la casa) queda en ella.
 */
class ClientAliases
{
    public function __construct(
        private ClientRepository $clientRepository,
        private SyncCommandRepository $commandRepository,
    ) {}

    /** El id de verdad de un cliente que mandó el celular (el mismo si no se unió a otro). */
    public function resolve(?string $clientId): ?string
    {
        return $clientId ? ($this->commandRepository->mergedClientId($clientId) ?? $clientId) : null;
    }

    /** El cliente que ya tiene esa cédula, si no es el mismo registro. */
    public function owner(array $command): ?Client
    {
        $document = (string) ($command['payload']['document_number'] ?? '');
        $owner = $document === '' ? null : $this->clientRepository->getByDocument($document);

        return $owner?->id === $command['entity_id'] ? null : $owner;
    }

    /**
     * ¿Es la misma persona? El nombre corto cabe en el largo ("Juan Pérez" en "Juan Carlos Pérez Gómez") o es el mismo
     * celular. Si no se parece, la cédula pudo quedar mal escrita: prestarle a otro sería peor que pedir que lo revisen.
     */
    public function samePerson(Client $owner, array $payload): bool
    {
        if (! empty($payload['phone']) && $payload['phone'] === $owner->phone) {
            return true;
        }
        $words = fn (?string $name) => array_values(array_unique(array_filter(explode(' ', Str::slug((string) $name, ' ')))));
        $typed = $words($payload['name'] ?? null);
        $known = $words($owner->name);

        return $typed && $known && (! array_diff($typed, $known) || ! array_diff($known, $typed));
    }
}
