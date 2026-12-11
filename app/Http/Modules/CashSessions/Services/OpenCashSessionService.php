<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Resources\CashSessionResource;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Support\BusinessDate;
use App\Support\Money;
use App\Support\Result;
use Illuminate\Support\Str;

/**
 * Abre la caja de un cobrador en una ruta con la base con la que sale. Cuenta desde la última liquidación de hoy (o desde
 * que empezó el día): lo que cobró antes de que la abrieran también entra. Una sola caja abierta por cobrador y ruta.
 */
class OpenCashSessionService extends BaseService
{
    public function __construct(
        private CashSessionRepository $cashSessionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routes = $this->collectionRouteRepository->getForUser(auth()->user());
            $assigned = $this->cashSessionRepository->collectorsOf($routes->pluck('id')->all())
                ->first(fn ($pair) => (string) $pair->user_id === (string) $data['user_id'] && (string) $pair->route_id === (string) $data['collection_route_id']);
            // Quien liquida también cobra o presta en rutas donde no está asignado: puede abrirse su propia caja.
            $route = $routes->first(fn ($row) => (string) $row->id === (string) $data['collection_route_id']);
            if (! $assigned && $route && (string) $data['user_id'] === (string) auth()->id()) {
                $assigned = (object) ['user_id' => auth()->id(), 'name' => auth()->user()->name, 'route_id' => $route->id, 'route' => $route->name, 'color' => $route->color];
            }
            if (! $assigned) {
                return Result::failure(error: 'Ese cobrador no trabaja en esa ruta.', code: 422);
            }
            if ($this->cashSessionRepository->openFor($data['user_id'], $data['collection_route_id'])) {
                return Result::failure(error: "{$assigned->name} ya tiene una caja abierta en {$assigned->route}: liquídala primero.", code: 422);
            }

            [$dayStart] = BusinessDate::range(BusinessDate::today());
            $last = $this->cashSessionRepository->lastClosedSince($data['user_id'], $data['collection_route_id'], $dayStart);
            $session = $this->cashSessionRepository->create([
                'id' => (string) Str::uuid7(),
                'collection_route_id' => $data['collection_route_id'],
                'user_id' => $data['user_id'],
                'status' => CashSession::STATUS_OPEN,
                'base_amount' => (int) $data['base_amount'],
                'opened_at' => $last?->closed_at ?? $dayStart,
                'opened_by' => auth()->id(),
                'open_note' => isset($data['note']) ? trim($data['note']) ?: null : null,
            ]);

            return Result::success(
                message: "Caja abierta a {$assigned->name} con base de ".Money::format((int) $data['base_amount']).'.',
                data: (new CashSessionResource($this->cashSessionRepository->getById($session->id)))->resolve(),
                code: 201,
            );
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos abrir la caja.', message: $th->getMessage());
        }
    }
}
