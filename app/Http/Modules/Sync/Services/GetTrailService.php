<?php

namespace App\Http\Modules\Sync\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Sync\Repositories\PositionRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** El recorrido de un cobrador en un día (por defecto hoy), para dibujarlo en el mapa. */
class GetTrailService extends BaseService
{
    public function __construct(
        private PositionRepository $positionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(string $userId, array $data): Result
    {
        try {
            [$from, $to] = BusinessDate::range($data['date'] ?? BusinessDate::today());

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: $this->positionRepository->trail($userId, $from, $to, $this->collectionRouteRepository->idsLimitedTo(auth()->user()))->map(fn ($point) => [
                'latitude' => (float) $point->latitude,
                'longitude' => (float) $point->longitude,
                'accuracy' => $point->accuracy,
                'recorded_at' => $point->recorded_at?->toIso8601String(),
            ])->values());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
