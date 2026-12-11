<?php

namespace App\Http\Modules\Clients\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Clients\Requests\CreateClientRequest;
use App\Http\Modules\Clients\Requests\GetAllClientRequest;
use App\Http\Modules\Clients\Requests\SaveLocationClientRequest;
use App\Http\Modules\Clients\Requests\UpdateClientRequest;
use App\Http\Modules\Clients\Services\CreateClientService;
use App\Http\Modules\Clients\Services\GetAllClientService;
use App\Http\Modules\Clients\Services\GetByDocumentClientService;
use App\Http\Modules\Clients\Services\GetByIdClientService;
use App\Http\Modules\Clients\Services\GetPayHistoryClientService;
use App\Http\Modules\Clients\Services\SaveLocationClientService;
use App\Http\Modules\Clients\Services\UpdateClientService;
use Illuminate\Http\JsonResponse;

class ClientController extends BaseController
{
    public function __construct(
        protected GetAllClientService $getAllClientService,
        protected GetByIdClientService $getByIdClientService,
        protected GetByDocumentClientService $getByDocumentClientService,
        protected CreateClientService $createClientService,
        protected UpdateClientService $updateClientService,
        protected SaveLocationClientService $saveLocationClientService,
        protected GetPayHistoryClientService $getPayHistoryClientService,
    ) {}

    public function getAll(GetAllClientRequest $request): JsonResponse
    {
        return $this->response($this->getAllClientService->execute($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getByIdClientService->execute($id));
    }

    /** Cómo paga: puntaje, % a tiempo, atrasos y el calendario de las últimas semanas. */
    public function payHistory(string $id): JsonResponse
    {
        return $this->response($this->getPayHistoryClientService->execute($id));
    }

    public function findByDocument(string $document): JsonResponse
    {
        return $this->response($this->getByDocumentClientService->execute($document));
    }

    public function store(CreateClientRequest $request): JsonResponse
    {
        return $this->response($this->createClientService->execute($request->validated()));
    }

    public function update(UpdateClientRequest $request, string $id): JsonResponse
    {
        return $this->response($this->updateClientService->execute($id, $request->validated()));
    }

    public function saveLocation(SaveLocationClientRequest $request, string $id): JsonResponse
    {
        return $this->response($this->saveLocationClientService->execute($id, $request->validated()));
    }
}
