<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Clients\Resources\ClientResource;
use App\Support\Country;
use App\Support\Result;

/** Antes de registrar un cliente (o de prestarle) se busca por cédula: si existe, se usan sus datos. */
class GetByDocumentClientService extends BaseService
{
    public function __construct(private ClientRepository $clientRepository) {}

    public function execute(string $documentNumber): Result
    {
        try {
            $client = $this->clientRepository->getByDocument(Country::current()->cleanDocument($documentNumber));
            if (! $client) {
                return Result::failure(error: 'No hay un cliente con '.Country::current()->documentName('ese').'.', code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new ClientResource($client))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
