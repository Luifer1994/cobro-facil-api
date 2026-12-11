<?php

namespace App\Http\Modules\Dashboard\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Dashboard\Repositories\DashboardRepository;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Support\BusinessDate;
use App\Support\Result;

/**
 * Para el mapa "En vivo": cada cliente que toca hoy en las rutas que ve el usuario (o en `route_id`), en su casa, con
 * cómo va: pagó · no pagó · pendiente. Si pagó y "no pagó" el mismo día, cuenta lo último.
 */
class GetDayStopsService extends BaseService
{
    public function __construct(
        private DashboardRepository $dashboardRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routes = $this->collectionRouteRepository->getForUser(auth()->user());
            if (! empty($data['route_id'])) {
                $routes = $routes->where('id', $data['route_id']);
            }
            $today = BusinessDate::today();
            [$from, $to] = BusinessDate::range($today);

            $stops = $this->dashboardRepository->dayStops($routes->pluck('id')->all(), $today, $from, $to)->map(function ($row) {
                $noPayLast = $row->visited_at && (! $row->paid_at || $row->visited_at > $row->paid_at);
                $status = $row->paid && ! $noPayLast ? 'paid' : ($row->visited_at ? 'no_pay' : 'pending');

                return [
                    'loan_id' => $row->loan_id,
                    'code' => 'CR-'.str_pad((string) $row->number, 4, '0', STR_PAD_LEFT),
                    'route_id' => $row->route_id,
                    'name' => $row->name,
                    'lat' => (float) $row->latitude,
                    'lng' => (float) $row->longitude,
                    'status' => $status,
                    'amount' => $status === 'paid' ? (int) $row->paid : (int) ($row->owed ?? 0),
                    'reason' => $status === 'no_pay' ? (CollectionVisit::REASONS[$row->reason] ?? $row->reason) : null,
                ];
            })->values();

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: [
                'stops' => $stops,
                'counts' => [
                    'paid' => $stops->where('status', 'paid')->count(),
                    'no_pay' => $stops->where('status', 'no_pay')->count(),
                    'pending' => $stops->where('status', 'pending')->count(),
                ],
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
