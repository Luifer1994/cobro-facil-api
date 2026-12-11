<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Resources\CashSessionResource;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/** Historial de cajas (liquidaciones de días anteriores) de quienes trabajan en las rutas que ve, por cobrador y rango. */
class GetAllCashSessionService extends BaseService
{
    public function __construct(
        private CashSessionRepository $cashSessionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routeIds = $this->collectionRouteRepository->getForUser(auth()->user())->pluck('id')->all();
            [$from] = BusinessDate::range($data['from'] ?? now()->subDays(30)->toDateString());
            [, $to] = BusinessDate::range($data['to'] ?? BusinessDate::today());
            $userIds = $this->cashSessionRepository->visibleUserIds($routeIds, (string) auth()->id());
            $page = $this->cashSessionRepository->history($userIds, (int) ($data['limit'] ?? 20), $data['user_id'] ?? null, $from, $to, $data['status'] ?? 'closed', (bool) ($data['differences'] ?? false));
            $page->setCollection($page->getCollection()->map(fn ($session) => (new CashSessionResource($session))->resolve()));

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: $page);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
