<?php

namespace App\Http\Modules\CollectionRoutes\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\CollectionRoutes\Resources\CollectionRouteResource;
use App\Support\Result;

class GetByIdCollectionRouteService extends BaseService
{
    public function __construct(private CollectionRouteRepository $collectionRouteRepository) {}

    public function execute(string $id): Result
    {
        try {
            $route = $this->collectionRouteRepository->getById($id);
            if (! $route) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new CollectionRouteResource($route))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
