<?php

namespace App\Http\Modules\CashSessions\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Repositories\CashSessionRepository;
use App\Http\Modules\CashSessions\Resources\CashSessionResource;
use App\Http\Modules\CashSessions\Support\CashAccount;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Support\BusinessDate;
use App\Support\Result;

/**
 * Liquidación del día (docs/design-system: liquidacion): cada cobrador de cada ruta que ve el usuario con su caja
 * abierta (cuenta en vivo) y las que ya se liquidaron hoy. Sin caja abierta no puede cobrar, prestar ni gastar
 * (EnsureCashOpenService). Arriba, lo que deben entregar entre todos.
 */
class GetCashBoardService extends BaseService
{
    public function __construct(
        private CashSessionRepository $cashSessionRepository,
        private CollectionRouteRepository $collectionRouteRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $routeIds = $this->collectionRouteRepository->getForUser(auth()->user())->pluck('id')->all();
            $day = $data['date'] ?? BusinessDate::today();
            [$from, $to] = BusinessDate::range($day);
            $now = now()->toDateTimeString();
            $sessions = $this->cashSessionRepository->ofDay($routeIds, $from, $to);
            $hero = ['to_deliver' => 0, 'base' => 0, 'cash_collected' => 0, 'lent_cash' => 0, 'expenses' => 0, 'closed' => 0, 'open' => 0];

            $pairs = $this->cashSessionRepository->collectorsOf($routeIds);
            // Cajas de hoy de quien no está asignado a la ruta (p. ej. el administrador que se abrió la suya).
            $sessions->reject(fn ($session) => $pairs->contains(fn ($pair) => (string) $pair->user_id === (string) $session->user_id && (string) $pair->route_id === (string) $session->collection_route_id))
                ->unique(fn ($session) => $session->user_id.'|'.$session->collection_route_id)
                ->each(fn ($session) => $pairs->push((object) [
                    'user_id' => $session->user_id,
                    'name' => $session->collector?->name ?? 'Usuario',
                    'route_id' => $session->collection_route_id,
                    'route' => $session->route?->name ?? '',
                    'color' => $session->route?->color,
                ]));

            $rows = $pairs->map(function ($pair) use ($sessions, $now, &$hero) {
                $own = $sessions->where('user_id', $pair->user_id)->where('collection_route_id', $pair->route_id)->values();
                $open = $own->firstWhere('status', CashSession::STATUS_OPEN);
                $closed = $own->where('status', CashSession::STATUS_CLOSED)->values();
                $openData = null;
                if ($open) {
                    $totals = $this->cashSessionRepository->totals($pair->user_id, $pair->route_id, $open->opened_at->toDateTimeString(), $now, $open->id);
                    $openData = (new CashSessionResource($open, $totals))->resolve();
                    $this->add($hero, $open->base_amount + $totals['top_ups'], $totals, CashAccount::expected($open->base_amount, $totals));
                    $hero['open']++;
                }
                foreach ($closed as $session) {
                    $this->add($hero, $session->base_amount + ($session->totals['top_ups'] ?? 0), $session->totals ?? [], 0);
                    $hero['closed']++;
                }
                return [
                    'user_id' => $pair->user_id,
                    'name' => $pair->name,
                    'route_id' => $pair->route_id,
                    'route' => $pair->route,
                    'color' => $pair->color,
                    'open' => $openData,
                    'closed' => $closed->map(fn ($session) => (new CashSessionResource($session))->resolve())->values(),
                ];
            })->values();

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: ['date' => $day, 'hero' => $hero, 'rows' => $rows]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }

    private function add(array &$hero, int $base, array $totals, int $toDeliver): void
    {
        $hero['base'] += $base;
        $hero['cash_collected'] += $totals['cash_collected'] ?? 0;
        $hero['lent_cash'] += $totals['lent_cash'] ?? 0;
        $hero['expenses'] += $totals['expenses'] ?? 0;
        $hero['to_deliver'] += $toDeliver;
    }
}
