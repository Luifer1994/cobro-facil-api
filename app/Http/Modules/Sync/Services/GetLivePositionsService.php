<?php

namespace App\Http\Modules\Sync\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Sync\Repositories\PositionRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** Para abrir el mapa "En vivo": la última posición de hoy de cada cobrador (lo siguiente llega por Reverb). */
class GetLivePositionsService extends BaseService
{
    public function __construct(
        private PositionRepository $positionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            [$from] = BusinessDate::range(BusinessDate::today());
            $rows = $this->positionRepository->latestSince($from, $data['route_id'] ?? null, $this->collectionRouteRepository->idsLimitedTo(auth()->user()));

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: $rows->map(fn ($row) => [
                'user_id' => $row->user_id,
                'name' => $row->user_name,
                'route_id' => $row->collection_route_id,
                'latitude' => (float) $row->latitude,
                'longitude' => (float) $row->longitude,
                'accuracy' => $row->accuracy,
                'battery' => $row->battery,
                'recorded_at' => $row->recorded_at?->toIso8601String(),
            ])->values());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
