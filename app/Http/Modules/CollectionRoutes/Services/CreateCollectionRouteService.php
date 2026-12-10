<?php

namespace App\Http\Modules\CollectionRoutes\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\CollectionRoutes\Resources\CollectionRouteResource;
use App\Support\Result;
use Illuminate\Support\Facades\DB;

class CreateCollectionRouteService extends BaseService
{
    public function __construct(private CollectionRouteRepository $collectionRouteRepository) {}

    public function execute(array $data): Result
    {
        DB::beginTransaction();

        try {
            $route = $this->collectionRouteRepository->create([
                'name' => trim($data['name']),
                'color' => $data['color'],
                'daily_goal' => (int) $data['daily_goal'],
                'loan_limit' => $data['loan_limit'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
            $this->collectionRouteRepository->syncCollectors($route, $data['user_ids'] ?? []);
            DB::commit();

            return Result::success(message: self::MESSAGE_CREATED_SUCCESS, data: (new CollectionRouteResource($route->load('users:id,name')))->resolve());
        } catch (\Throwable $th) {
            DB::rollBack();

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
