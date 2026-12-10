<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Clients\Resources\ClientResource;
use App\Support\Result;

class GetByIdClientService extends BaseService
{
    public function __construct(private ClientRepository $clientRepository) {}

    public function execute(string $id): Result
    {
        try {
            $client = $this->clientRepository->getById($id);
            if (! $client) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new ClientResource($client))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
