<?php

namespace App\Http\Modules\Dashboard\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\Dashboard\Repositories\DashboardRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\BusinessDate;
use App\Support\Result;
use Carbon\CarbonImmutable;

/**
 * El panel del negocio ("Así va el día", docs/design-system: panel) sobre las rutas que ve el usuario (todas con
 * routes-all-access, si no las suyas). Cada bloque sale solo si tiene el permiso de lo que muestra, nunca por rol:
 * cobros (payments-list), cartera y préstamos (loans-list), gastos (expenses-list), cobradores en vivo (routes-live),
 * créditos por aprobar (loans-approve). Las cifras (cobros, cartera y utilidad) piden además dashboard-business: quien solo
 * tiene el mapa en vivo ve los cobradores. `route_id` lo limita a una ruta.
 *
 * `from`/`to` (días del negocio) cambian el periodo: cobrado, prestado, gastos, la gráfica, las rutas, los cobradores y
 * los cobros lejos de la casa salen de ese periodo, y la utilidad se compara con el periodo anterior del mismo largo.
 * `all`: todo, desde el primer movimiento hasta hoy (la gráfica por mes, sin comparar).
 * Sin periodo es hoy: con la meta del día (lo que falta por cobrar) y la utilidad del mes contra el mes pasado.
 * La cartera es siempre la de ahora.
 */
class GetDashboardService extends BaseService
{
    public const DAYS = 15;

    /** Más días que esto, la gráfica va por mes. */
    public const DAILY_MAX_DAYS = 62;

    public const MAX_DAYS = 366;

    /** Sin posición hace más de esto, el cobrador sale "sin señal". */
    public const STALE_MINUTES = 10;

    public function __construct(
        private DashboardRepository $dashboardRepository,
        private CollectionRouteRepository $collectionRouteRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $user = auth()->user();
            // `routes` lleva siempre todas las que ve (para elegir otra); las cifras salen solo de la elegida.
            $all = $this->collectionRouteRepository->getForUser($user);
            $routes = empty($data['route_id']) ? $all : $all->where('id', $data['route_id'])->values();
            $routeIds = $routes->pluck('id')->all();
            $settings = $this->businessSettingRepository->current();
            $today = BusinessDate::today();
            [$dayFrom, $dayTo] = BusinessDate::range($today);
            $everything = ! empty($data['all']);
            $start = $everything ? ($this->dashboardRepository->firstActivityDay($routeIds) ?? $today) : ($data['from'] ?? $today);
            $end = $everything ? $today : min($data['to'] ?? $today, $today);
            if (! $everything && CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) >= self::MAX_DAYS) {
                return Result::failure(error: 'Elige un periodo de máximo un año.', code: 422);
            }
            $isToday = ! $everything && $start === $today && $end === $today;
            [$from] = BusinessDate::range($start);
            [, $to] = BusinessDate::range($end);
            $can = fn (string $permission) => $user->can($permission);
            $figures = $can('dashboard-business');
            $result = ['date' => $today, 'period' => ['from' => $start, 'to' => $end, 'today' => $isToday, 'all' => $everything, 'days' => CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) + 1], 'routes' => $all->map(fn ($route) => ['id' => $route->id, 'name' => $route->name, 'color' => $route->color])->values()];

            if ($routeIds === []) {
                return Result::success(message: self::MESSAGE_GET_SUCCESS, data: $result);
            }

            if ($figures && $can('payments-list')) {
                $result['today'] = $isToday ? $this->today($routeIds, $today, $dayFrom, $dayTo, $can) : $this->period($routeIds, $from, $to, $can);
                $result['daily'] = $isToday ? $this->daily($routeIds, $today) : $this->series($routeIds, $start, $end, $everything);
                $result['by_route'] = $this->byRoute($routes, $routeIds, $today, $from, $to, $isToday);
            }
            if ($figures && $can('loans-list')) {
                $result['portfolio'] = $this->dashboardRepository->portfolio($routeIds, $today, $settings->overdue_after);
                $result['month'] = $isToday ? $this->month($routeIds, $today, $can('expenses-list')) : $this->periodProfit($routeIds, $start, $end, $can('expenses-list'), $everything);
            }
            if ($can('routes-live')) {
                $result['collectors'] = $this->collectors($routeIds, $from, $to, $dayFrom);
            }
            $result['alerts'] = $this->alerts($routeIds, $from, $to, (int) $settings->geofence_meters, $can, $result['collectors'] ?? []);

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: $result);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }

    private function today(array $routeIds, string $today, string $from, string $to, callable $can): array
    {
        $collected = array_sum($this->dashboardRepository->collectedByRoute($routeIds, $from, $to));
        $owed = $this->dashboardRepository->owedToday($routeIds, $today);
        $visited = $this->dashboardRepository->visitedLoans($routeIds, $from, $to);
        $pendingLoans = $owed->reject(fn ($row) => isset($visited[$row->loan_id]));

        // Igual que "Cobrar hoy" (GetDayPaymentService): lo que falta es de los que no se han visitado.
        $pending = (int) $pendingLoans->sum('owed');

        return [
            'collected' => $collected,
            'pending' => $pending,
            'goal' => $collected + $pending,
            'visits' => count($visited) + $pendingLoans->count(),
            'visited' => count($visited),
            'loaned' => $can('loans-list') ? $this->dashboardRepository->loanedBetween($routeIds, $from, $to) : null,
            'expenses' => $can('expenses-list') ? $this->dashboardRepository->expensesBetween($routeIds, $from, $to) : null,
        ];
    }

    /** El periodo elegido (no es hoy): lo cobrado, prestado y gastado, y cuántos créditos se visitaron. Sin meta. */
    private function period(array $routeIds, string $from, string $to, callable $can): array
    {
        return [
            'collected' => array_sum($this->dashboardRepository->collectedByRoute($routeIds, $from, $to)),
            'pending' => null,
            'goal' => null,
            'visits' => null,
            'visited' => count($this->dashboardRepository->visitedLoans($routeIds, $from, $to)),
            'loaned' => $can('loans-list') ? $this->dashboardRepository->loanedBetween($routeIds, $from, $to) : null,
            'expenses' => $can('expenses-list') ? $this->dashboardRepository->expensesBetween($routeIds, $from, $to) : null,
        ];
    }

    /** Recaudo del periodo: por día (hasta 62 días) o por mes. */
    private function series(array $routeIds, string $start, string $end, bool $byMonth = false): array
    {
        [$from] = BusinessDate::range($start);
        [, $to] = BusinessDate::range($end);
        $byDay = $this->dashboardRepository->collectedByDay($routeIds, $from, $to);
        $first = CarbonImmutable::parse($start);
        $days = $first->diffInDays(CarbonImmutable::parse($end)) + 1;

        if (! $byMonth && $days <= self::DAILY_MAX_DAYS) {
            return collect(range(0, $days - 1))->map(function ($offset) use ($first, $byDay) {
                $day = $first->addDays($offset)->toDateString();

                return ['date' => $day, 'amount' => $byDay[$day] ?? 0, 'today' => false];
            })->all();
        }

        $byMonth = collect($byDay)->groupBy(fn ($amount, $day) => substr($day, 0, 7), true)->map(fn ($days) => (int) $days->sum());
        $months = [];
        for ($month = $first->startOfMonth(); $month->lessThanOrEqualTo(CarbonImmutable::parse($end)); $month = $month->addMonthNoOverflow()) {
            $key = $month->format('Y-m');
            $months[] = ['date' => $key, 'amount' => $byMonth[$key] ?? 0, 'today' => false, 'month' => true];
        }

        return $months;
    }

    /** Utilidad del periodo (interés cobrado menos gastos) contra el periodo anterior del mismo largo. */
    private function periodProfit(array $routeIds, string $start, string $end, bool $withExpenses, bool $all = false): array
    {
        $profit = function (string $a, string $b) use ($routeIds, $withExpenses) {
            [$from] = BusinessDate::range($a);
            [, $to] = BusinessDate::range($b);

            return $this->dashboardRepository->interestCollected($routeIds, $from, $to) - ($withExpenses ? $this->dashboardRepository->expensesBetween($routeIds, $from, $to) : 0);
        };
        $first = CarbonImmutable::parse($start);
        $days = $first->diffInDays(CarbonImmutable::parse($end)) + 1;
        $current = $profit($start, $end);
        if ($all) {
            return ['profit' => $current, 'previous' => null, 'trend' => null, 'period' => true, 'all' => true];
        }
        $previous = $profit($first->subDays($days)->toDateString(), $first->subDay()->toDateString());

        return ['profit' => $current, 'previous' => $previous, 'trend' => $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null, 'period' => true];
    }

    /** Recaudo de los últimos 15 días (hoy en curso al final). */
    private function daily(array $routeIds, string $today): array
    {
        $start = CarbonImmutable::parse($today)->subDays(self::DAYS - 1);
        [$from] = BusinessDate::range($start->toDateString());
        [, $to] = BusinessDate::range($today);
        $byDay = $this->dashboardRepository->collectedByDay($routeIds, $from, $to);

        return collect(range(0, self::DAYS - 1))->map(function ($offset) use ($start, $byDay, $today) {
            $day = $start->addDays($offset)->toDateString();

            return ['date' => $day, 'amount' => $byDay[$day] ?? 0, 'today' => $day === $today];
        })->all();
    }

    /** Lo cobrado por ruta en el periodo; hoy, con su meta (lo cobrado más lo que falta). */
    private function byRoute($routes, array $routeIds, string $today, string $from, string $to, bool $isToday): array
    {
        $collected = $this->dashboardRepository->collectedByRoute($routeIds, $from, $to);
        $owed = $isToday ? $this->dashboardRepository->owedToday($routeIds, $today)->groupBy('route_id')->map(fn ($rows) => (int) $rows->sum('owed')) : collect();

        return $routes->map(fn ($route) => [
            'id' => $route->id,
            'name' => $route->name,
            'color' => $route->color,
            'collected' => $collected[$route->id] ?? 0,
            'goal' => $isToday ? ($collected[$route->id] ?? 0) + ($owed[$route->id] ?? 0) : null,
        ])->values()->all();
    }

    /** Utilidad del mes: interés cobrado menos gastos, contra el mes pasado. */
    private function month(array $routeIds, string $today, bool $withExpenses): array
    {
        $day = CarbonImmutable::parse($today);
        $profit = function (CarbonImmutable $start, CarbonImmutable $end) use ($routeIds, $withExpenses) {
            [$from] = BusinessDate::range($start->toDateString());
            [, $to] = BusinessDate::range($end->toDateString());
            $interest = $this->dashboardRepository->interestCollected($routeIds, $from, $to);

            return $interest - ($withExpenses ? $this->dashboardRepository->expensesBetween($routeIds, $from, $to) : 0);
        };
        $current = $profit($day->startOfMonth(), $day);
        // El mes pasado hasta el mismo día, para comparar parejo.
        $lastStart = $day->subMonthNoOverflow()->startOfMonth();
        $previous = $profit($lastStart, $lastStart->addDays(min($day->day, $lastStart->daysInMonth) - 1));

        return ['profit' => $current, 'previous' => $previous, 'trend' => $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null];
    }

    /** Lo que cobró cada cobrador en el periodo y su última posición de hoy (`$dayFrom`). */
    private function collectors(array $routeIds, string $from, string $to, string $dayFrom): array
    {
        $byCollector = $this->dashboardRepository->collectedByCollector($routeIds, $from, $to);
        $stale = now()->subMinutes(self::STALE_MINUTES);

        // Un cobrador con varias rutas sale una vez, con sus rutas juntas.
        return $this->dashboardRepository->collectors($routeIds, $dayFrom)->groupBy('id')->map(function ($rows) use ($byCollector, $stale) {
            $row = $rows->first();
            $seen = $row->recorded_at ? CarbonImmutable::parse($row->recorded_at, 'UTC') : null;

            return [
                'id' => $row->id,
                'name' => $row->name,
                'route_id' => $row->route_id,
                'route' => $rows->pluck('route')->unique()->join(' · '),
                'color' => $row->color,
                'collected' => $byCollector[$row->id]['amount'] ?? 0,
                'visited' => $byCollector[$row->id]['loans'] ?? 0,
                'position' => $seen ? ['lat' => (float) $row->latitude, 'lng' => (float) $row->longitude, 'accuracy' => $row->accuracy, 'battery' => $row->battery] : null,
                'seen_at' => $seen?->toIso8601String(),
                'offline' => $seen !== null && $seen->lessThan($stale),
            ];
        })->values()->all();
    }

    /** "Para revisar": créditos por aprobar, cobros lejos de la casa y cobradores sin señal. */
    private function alerts(array $routeIds, string $from, string $to, int $meters, callable $can, array $collectors): array
    {
        $alerts = [];
        if ($can('loans-approve') && ($pending = $this->dashboardRepository->pendingApprovals($routeIds)) > 0) {
            $alerts[] = ['kind' => 'approval', 'title' => $pending === 1 ? '1 crédito por aprobar' : "{$pending} créditos por aprobar", 'text' => 'Pasan el tope de quien los hizo.', 'to' => 'loans-list'];
        }
        if ($can('payments-list')) {
            foreach ($this->dashboardRepository->farPayments($routeIds, $from, $to, $meters) as $payment) {
                $alerts[] = ['kind' => 'far', 'title' => 'Cobro registrado lejos de la casa', 'text' => "{$payment->client} · {$payment->collector} registró el pago a ".number_format($payment->distance_meters / 1000, 1, ',', '.').' km del punto del cliente.', 'payment_id' => $payment->id];
            }
        }
        foreach ($collectors as $collector) {
            if ($collector['offline']) {
                $alerts[] = ['kind' => 'offline', 'title' => "{$collector['name']} sin señal", 'text' => "Ruta {$collector['route']}. Sus cobros se guardan y suben al volver la señal.", 'since' => $collector['seen_at']];
            }
        }

        return $alerts;
    }
}
