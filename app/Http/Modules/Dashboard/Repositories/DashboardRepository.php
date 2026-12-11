<?php

namespace App\Http\Modules\Dashboard\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Payments\Models\Payment;
use App\Support\BusinessDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Las cifras del panel, en SQL y sobre las rutas que ve el usuario. Las fechas de `recorded_at` están en UTC: el día se
 * arma en hora de Colombia (BusinessDate). Ninguna consulta recorre créditos uno por uno.
 */
class DashboardRepository extends BaseRepository
{
    public function __construct(protected Loan $loan)
    {
        parent::__construct($loan);
    }

    private function localDay(string $column): string
    {
        return "date(({$column} at time zone 'UTC') at time zone '".BusinessDate::TIMEZONE."')";
    }

    /** Cobrado por día: [Y-m-d => monto]. */
    /** El primer día con movimiento en las rutas (el primer cobro o crédito), para "todo". Null si no hay nada. */
    public function firstActivityDay(array $routeIds): ?string
    {
        $first = collect([
            DB::table('payments')->whereIn('collection_route_id', $routeIds)->min('recorded_at'),
            DB::table('loans')->whereIn('collection_route_id', $routeIds)->min('created_at'),
        ])->filter()->min();

        return $first ? \App\Support\BusinessDate::of(\Carbon\CarbonImmutable::parse($first, 'UTC')) : null;
    }

    public function collectedByDay(array $routeIds, string $from, string $to): array
    {
        return DB::table('payments')
            ->whereIn('collection_route_id', $routeIds)
            ->where('status', Payment::STATUS_VALID)
            ->whereBetween('recorded_at', [$from, $to])
            ->groupByRaw($this->localDay('recorded_at'))
            ->selectRaw($this->localDay('recorded_at').' as day, sum(amount) as amount')
            ->pluck('amount', 'day')
            ->map(fn ($amount) => (int) $amount)
            ->all();
    }

    /** Cobrado por ruta en el rango: [route_id => monto]. */
    public function collectedByRoute(array $routeIds, string $from, string $to): array
    {
        return DB::table('payments')
            ->whereIn('collection_route_id', $routeIds)
            ->where('status', Payment::STATUS_VALID)
            ->whereBetween('recorded_at', [$from, $to])
            ->groupBy('collection_route_id')
            ->selectRaw('collection_route_id, sum(amount) as amount')
            ->pluck('amount', 'collection_route_id')
            ->map(fn ($amount) => (int) $amount)
            ->all();
    }

    /** Cobrado por cobrador en el rango: [user_id => { amount, count }]. */
    public function collectedByCollector(array $routeIds, string $from, string $to): array
    {
        return DB::table('payments')
            ->whereIn('collection_route_id', $routeIds)
            ->where('status', Payment::STATUS_VALID)
            ->whereBetween('recorded_at', [$from, $to])
            ->groupBy('collected_by')
            ->selectRaw('collected_by, sum(amount) as amount, count(distinct loan_id) as loans')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->collected_by => ['amount' => (int) $row->amount, 'loans' => (int) $row->loans]])
            ->all();
    }

    /** Lo que deben hoy (vencido + cuota de hoy) los créditos activos: [{ loan_id, route_id, owed }]. */
    public function owedToday(array $routeIds, string $today): Collection
    {
        return DB::table('loan_installments')
            ->join('loans', 'loans.id', '=', 'loan_installments.loan_id')
            ->whereIn('loans.collection_route_id', $routeIds)
            ->where('loans.status', Loan::STATUS_ACTIVE)
            ->where('loan_installments.due_date', '<=', $today)
            ->whereColumn('loan_installments.paid', '<', 'loan_installments.amount')
            ->groupBy('loans.id', 'loans.collection_route_id')
            ->selectRaw('loans.id as loan_id, loans.collection_route_id as route_id, sum(loan_installments.amount - loan_installments.paid) as owed')
            ->get();
    }

    /** Créditos visitados en el rango (pagó o "no pagó"): [loan_id => route_id]. */
    public function visitedLoans(array $routeIds, string $from, string $to): array
    {
        $payments = DB::table('payments')->whereIn('collection_route_id', $routeIds)->where('status', Payment::STATUS_VALID)
            ->whereBetween('recorded_at', [$from, $to])->select(['loan_id', 'collection_route_id']);

        return DB::table('collection_visits')->whereIn('collection_route_id', $routeIds)->whereBetween('recorded_at', [$from, $to])
            ->select(['loan_id', 'collection_route_id'])
            ->union($payments)
            ->get()
            ->pluck('collection_route_id', 'loan_id')
            ->all();
    }

    /** Entregado en créditos creados en el rango (sin los por aprobar ni rechazados). */
    public function loanedBetween(array $routeIds, string $from, string $to): array
    {
        $row = DB::table('loans')
            ->whereIn('collection_route_id', $routeIds)
            ->whereIn('status', [Loan::STATUS_ACTIVE, Loan::STATUS_RENEWED, Loan::STATUS_PAID])
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('coalesce(sum(delivered_amount), 0) as amount, count(*) as count')
            ->first();

        return ['amount' => (int) $row->amount, 'count' => (int) $row->count];
    }

    public function expensesBetween(array $routeIds, string $from, string $to): int
    {
        return (int) DB::table('expenses')->whereIn('collection_route_id', $routeIds)->where('status', 'valid')
            ->whereBetween('recorded_at', [$from, $to])->sum('amount');
    }

    /**
     * Cartera activa: por crédito el saldo, cuántas cuotas vencidas y cuánto vencido; agregado en la calle, clientes y
     * estados (al día · atrasado · en mora desde `overdueAfter` cuotas vencidas, igual que LoanCalculator::status).
     */
    public function portfolio(array $routeIds, string $today, int $overdueAfter): array
    {
        $loans = DB::table('loan_installments')
            ->join('loans', 'loans.id', '=', 'loan_installments.loan_id')
            ->whereIn('loans.collection_route_id', $routeIds)
            ->where('loans.status', Loan::STATUS_ACTIVE)
            ->groupBy('loans.id', 'loans.client_id')
            ->selectRaw('loans.id, loans.client_id,
                sum(loan_installments.amount - loan_installments.paid) as balance,
                count(*) filter (where loan_installments.due_date < ? and loan_installments.paid < loan_installments.amount) as overdue_count,
                coalesce(sum(loan_installments.amount - loan_installments.paid) filter (where loan_installments.due_date < ?), 0) as overdue', [$today, $today])
            ->get();

        $states = ['al-dia' => ['count' => 0, 'amount' => 0], 'atrasado' => ['count' => 0, 'amount' => 0], 'mora' => ['count' => 0, 'amount' => 0]];
        foreach ($loans as $loan) {
            $state = $loan->overdue_count == 0 ? 'al-dia' : ($loan->overdue_count < max(1, $overdueAfter) ? 'atrasado' : 'mora');
            $states[$state]['count']++;
            $states[$state]['amount'] += (int) $loan->balance;
        }

        return [
            'in_street' => (int) $loans->sum('balance'),
            'active_loans' => $loans->count(),
            'active_clients' => $loans->pluck('client_id')->unique()->count(),
            'mora_count' => $states['mora']['count'],
            'mora_overdue' => (int) $loans->filter(fn ($loan) => $loan->overdue_count >= max(1, $overdueAfter))->sum('overdue'),
            'states' => $states,
        ];
    }

    /** Interés cobrado en el rango: de cada pago, la parte que es interés (proporción del total del crédito). */
    public function interestCollected(array $routeIds, string $from, string $to): int
    {
        return (int) DB::table('payments')
            ->join('loans', 'loans.id', '=', 'payments.loan_id')
            ->whereIn('payments.collection_route_id', $routeIds)
            ->where('payments.status', Payment::STATUS_VALID)
            ->whereBetween('payments.recorded_at', [$from, $to])
            ->where('loans.total', '>', 0)
            ->selectRaw('coalesce(sum(payments.amount::numeric * (loans.total - loans.amount) / loans.total), 0) as interest')
            ->value('interest');
    }

    public function pendingApprovals(array $routeIds): int
    {
        return DB::table('loans')->whereIn('collection_route_id', $routeIds)->where('status', Loan::STATUS_PENDING)->count();
    }

    /** Pagos registrados lejos de la casa del cliente (antifraude). */
    public function farPayments(array $routeIds, string $from, string $to, int $meters): Collection
    {
        return DB::table('payments')
            ->join('clients', 'clients.id', '=', 'payments.client_id')
            ->leftJoin('users', 'users.id', '=', 'payments.collected_by')
            ->whereIn('payments.collection_route_id', $routeIds)
            ->where('payments.status', Payment::STATUS_VALID)
            ->whereBetween('payments.recorded_at', [$from, $to])
            ->where('payments.distance_meters', '>', $meters)
            ->orderByDesc('payments.distance_meters')
            ->limit(5)
            ->get(['payments.id', 'payments.amount', 'payments.distance_meters', 'clients.name as client', 'users.name as collector']);
    }

    /** Cobradores de las rutas con su última posición de hoy. */
    public function collectors(array $routeIds, string $from): Collection
    {
        $latest = DB::table('positions')
            ->selectRaw('distinct on (user_id) user_id, latitude, longitude, accuracy, battery, recorded_at')
            ->where('recorded_at', '>=', $from)
            ->orderBy('user_id')
            ->orderByDesc('recorded_at');

        return DB::table('collection_route_user')
            ->join('users', 'users.id', '=', 'collection_route_user.user_id')
            ->join('collection_routes', 'collection_routes.id', '=', 'collection_route_user.collection_route_id')
            ->leftJoinSub($latest, 'last', 'last.user_id', '=', 'users.id')
            ->whereIn('collection_route_user.collection_route_id', $routeIds)
            ->where('users.is_active', true)
            ->get(['users.id', 'users.name', 'collection_routes.id as route_id', 'collection_routes.name as route', 'collection_routes.color',
                'last.latitude', 'last.longitude', 'last.accuracy', 'last.battery', 'last.recorded_at']);
    }

    /**
     * Las casas de los clientes que tocan hoy en las rutas, con cómo van: pagó (y cuánto), no pagó (y el motivo) o
     * pendiente (y cuánto debe hoy). Solo los que tienen el pin de la casa.
     */
    public function dayStops(array $routeIds, string $today, string $from, string $to): \Illuminate\Support\Collection
    {
        $owed = DB::table('loan_installments')
            ->join('loans', 'loans.id', '=', 'loan_installments.loan_id')
            ->whereIn('loans.collection_route_id', $routeIds)
            ->where('loans.status', Loan::STATUS_ACTIVE)
            ->where('loan_installments.due_date', '<=', $today)
            ->whereColumn('loan_installments.paid', '<', 'loan_installments.amount')
            ->groupBy('loans.id')
            ->selectRaw('loans.id as loan_id, sum(loan_installments.amount - loan_installments.paid) as owed');
        $paid = DB::table('payments')
            ->whereIn('collection_route_id', $routeIds)->where('status', Payment::STATUS_VALID)->whereBetween('recorded_at', [$from, $to])
            ->groupBy('loan_id')->selectRaw('loan_id, sum(amount) as paid, max(recorded_at) as paid_at');
        $visits = DB::table('collection_visits')
            ->whereIn('collection_route_id', $routeIds)->whereBetween('recorded_at', [$from, $to])
            ->selectRaw('distinct on (loan_id) loan_id, reason, recorded_at as visited_at')->orderBy('loan_id')->orderByDesc('recorded_at');

        return DB::table('loans')
            ->join('clients', 'clients.id', '=', 'loans.client_id')
            ->leftJoinSub($owed, 'owed', 'owed.loan_id', '=', 'loans.id')
            ->leftJoinSub($paid, 'paid', 'paid.loan_id', '=', 'loans.id')
            ->leftJoinSub($visits, 'visit', 'visit.loan_id', '=', 'loans.id')
            ->whereIn('loans.collection_route_id', $routeIds)
            ->whereNotNull('clients.latitude')
            ->where(fn ($query) => $query->whereNotNull('owed.loan_id')->orWhereNotNull('paid.loan_id')->orWhereNotNull('visit.loan_id'))
            ->get([
                'loans.id as loan_id', 'loans.number', 'loans.collection_route_id as route_id', 'clients.name', 'clients.latitude', 'clients.longitude',
                'owed.owed', 'paid.paid', 'paid.paid_at', 'visit.reason', 'visit.visited_at',
            ]);
    }
}
