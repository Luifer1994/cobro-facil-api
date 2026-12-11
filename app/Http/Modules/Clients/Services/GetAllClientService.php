<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Clients\Resources\ClientResource;
use App\Support\Result;

class GetAllClientService extends BaseService
{
    public function __construct(private ClientRepository $clientRepository) {}

    public function execute(array $data): Result
    {
        try {
            $clients = $this->clientRepository->getAll(
                (int) ($data['limit'] ?? 10),
                $data['search'] ?? null,
                isset($data['blocked']) ? (bool) $data['blocked'] : null,
                $data['score'] ?? null,
            );
            $clients->setCollection(
                $clients->getCollection()->map(fn ($client) => (new ClientResource($client))->resolve())
            );

            return Result::success(data: $clients, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
