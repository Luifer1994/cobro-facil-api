<?php

namespace App\Http\Modules\CollectionRoutes\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\CollectionRoutes\Resources\CollectionRouteResource;
use App\Support\Result;

class GetAllCollectionRouteService extends BaseService
{
    public function __construct(private CollectionRouteRepository $collectionRouteRepository) {}

    public function execute(array $data): Result
    {
        try {
            $routes = $this->collectionRouteRepository->getAll(
                (int) ($data['limit'] ?? 10),
                $data['search'] ?? null,
                isset($data['active']) ? (bool) $data['active'] : null,
            );
            $routes->setCollection(
                $routes->getCollection()->map(fn ($route) => (new CollectionRouteResource($route))->resolve())
            );

            return Result::success(data: $routes, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
