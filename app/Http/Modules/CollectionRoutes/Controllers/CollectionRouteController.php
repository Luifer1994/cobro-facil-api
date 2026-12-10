<?php

namespace App\Http\Modules\CollectionRoutes\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\CollectionRoutes\Requests\CreateCollectionRouteRequest;
use App\Http\Modules\CollectionRoutes\Requests\GetAllCollectionRouteRequest;
use App\Http\Modules\CollectionRoutes\Requests\UpdateCollectionRouteRequest;
use App\Http\Modules\CollectionRoutes\Services\CreateCollectionRouteService;
use App\Http\Modules\CollectionRoutes\Services\GetAllCollectionRouteService;
use App\Http\Modules\CollectionRoutes\Services\GetByIdCollectionRouteService;
use App\Http\Modules\CollectionRoutes\Services\UpdateCollectionRouteService;
use Illuminate\Http\JsonResponse;

class CollectionRouteController extends BaseController
{
    public function __construct(
        protected GetAllCollectionRouteService $getAllCollectionRouteService,
        protected GetByIdCollectionRouteService $getByIdCollectionRouteService,
        protected CreateCollectionRouteService $createCollectionRouteService,
        protected UpdateCollectionRouteService $updateCollectionRouteService,
    ) {}

    public function getAll(GetAllCollectionRouteRequest $request): JsonResponse
    {
        return $this->response($this->getAllCollectionRouteService->execute($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getByIdCollectionRouteService->execute($id));
    }

    public function store(CreateCollectionRouteRequest $request): JsonResponse
    {
        return $this->response($this->createCollectionRouteService->execute($request->validated()));
    }

    public function update(UpdateCollectionRouteRequest $request, string $id): JsonResponse
    {
        return $this->response($this->updateCollectionRouteService->execute($id, $request->validated()));
    }
}
