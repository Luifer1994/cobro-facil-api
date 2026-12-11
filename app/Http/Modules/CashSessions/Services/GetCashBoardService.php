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
 * Liquidación del día (docs/design-system: liquidacion): una fila por cada persona que trabaja en las rutas que ve el
 * usuario (la caja es de la persona, no de la ruta). En cada fila: sus rutas, la caja abierta con su cuenta en vivo, las
 * que ya se liquidaron ese día y lo que hizo en todo el día (todas sus cajas). Sin caja abierta no puede cobrar, prestar
 * ni gastar (EnsureCashOpenService). Arriba, lo que deben entregar entre todos.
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
            $until = min($to, $now);
            $selfId = (string) auth()->id();
            $userIds = $this->cashSessionRepository->visibleUserIds($routeIds, $selfId);
            $sessions = $this->cashSessionRepository->ofDay($userIds, $from, $to);
            $hero = ['to_deliver' => 0, 'base' => 0, 'cash_collected' => 0, 'lent_cash' => 0, 'expenses' => 0, 'closed' => 0, 'open' => 0];

            // Personas: las asignadas a las rutas (con sus rutas) y quien consulta si ese día tuvo caja.
            $people = $this->cashSessionRepository->collectorsOf($routeIds)->groupBy(fn ($pair) => (string) $pair->user_id)
                ->map(fn ($pairs) => (object) [
                    'user_id' => (string) $pairs->first()->user_id,
                    'name' => $pairs->first()->name,
                    'routes' => $pairs->map(fn ($pair) => ['id' => $pair->route_id, 'name' => $pair->route, 'color' => $pair->color])->values()->all(),
                ]);
            $own = $sessions->firstWhere('user_id', $selfId);
            if (! $people->has($selfId) && $own) {
                $people->put($selfId, (object) ['user_id' => $selfId, 'name' => $own->collector?->name ?? 'Tú', 'routes' => []]);
            }

            $rows = $people->values()->map(function ($person) use ($sessions, $now, $from, $until, &$hero) {
                $mine = $sessions->where('user_id', $person->user_id)->values();
                $open = $mine->firstWhere('status', CashSession::STATUS_OPEN);
                $closed = $mine->where('status', CashSession::STATUS_CLOSED)->values();
                $openData = null;
                if ($open) {
                    $totals = $this->cashSessionRepository->totals($person->user_id, $open->opened_at->toDateTimeString(), $now, $open->id);
                    $openData = (new CashSessionResource($open, $totals))->resolve();
                    $this->add($hero, $open->base_amount + $totals['top_ups'], $totals, CashAccount::expected($open->base_amount, $totals));
                    $hero['open']++;
                }
                foreach ($closed as $session) {
                    $this->add($hero, $session->base_amount + ($session->totals['top_ups'] ?? 0), $session->totals ?? [], 0);
                    $hero['closed']++;
                }

                return [
                    'user_id' => $person->user_id,
                    'name' => $person->name,
                    'routes' => $person->routes,
                    'color' => $person->routes[0]['color'] ?? null,
                    'open' => $openData,
                    'closed' => $closed->map(fn ($session) => (new CashSessionResource($session))->resolve())->values(),
                    // Todo lo que hizo ese día, sume las cajas que sume.
                    'day' => $mine->isEmpty() ? null : $this->cashSessionRepository->totals($person->user_id, $from, $until),
                    // Sus cuentas (efectivo y personales) para abrirle caja, con lo que le quedó en cada una al liquidar.
                    'hand_accounts' => $this->cashSessionRepository->handAccountsOf($person->user_id)->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'is_system' => (bool) $row->is_system, 'logo_url' => $row->logo_url])->values()->all(),
                    'suggested_base' => $open ? [] : $this->cashSessionRepository->lastKept($person->user_id),
                ];
            })->sortBy(fn ($row) => [$row['open'] ? 0 : ($row['closed']->isNotEmpty() ? 1 : 2), $row['name']])->values();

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
