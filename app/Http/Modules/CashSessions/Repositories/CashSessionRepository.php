<?php

namespace App\Http\Modules\CashSessions\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\CashSessions\Models\CashSessionTopUp;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Payments\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cajas y su cuenta. La caja es del usuario (una abierta a la vez, sirve en todas sus rutas). Su cuenta sale de lo que
 * hizo entre que se abrió y se cerró, en cualquier ruta: pagos que cobró (efectivo y otros medios), créditos que entregó
 * (lo que salió en efectivo) y gastos (lo pagado en efectivo); más las recargas.
 */
class CashSessionRepository extends BaseRepository
{
    private const RELATIONS = ['collector:id,name,phone', 'route:id,name,color', 'opener:id,name', 'closer:id,name', 'topUps.creator:id,name'];

    public function __construct(protected CashSession $session)
    {
        parent::__construct($session);
    }

    public function getById(string $id): ?CashSession
    {
        return $this->session->newQuery()->with(self::RELATIONS)->where('id', $id)->first();
    }

    public function openFor(string $userId): ?CashSession
    {
        return $this->session->newQuery()->with(self::RELATIONS)->where('user_id', $userId)->where('status', CashSession::STATUS_OPEN)->first();
    }

    /** La última caja cerrada del usuario desde `since` (para saber desde cuándo cuenta la siguiente). */
    public function lastClosedSince(string $userId, string $since): ?CashSession
    {
        return $this->session->newQuery()
            ->where('user_id', $userId)->where('status', CashSession::STATUS_CLOSED)
            ->where('closed_at', '>=', $since)->orderByDesc('closed_at')->first();
    }

    /** ¿Tenía caja abierta el usuario en ese momento? (abierta antes y cerrada después, o todavía abierta). */
    public function coveredAt(string $userId, string $moment): bool
    {
        return $this->session->newQuery()
            ->where('user_id', $userId)
            ->where('opened_at', '<=', $moment)
            ->where(fn ($query) => $query->whereNull('closed_at')->orWhere('closed_at', '>=', $moment))
            ->exists();
    }

    /** Cajas de un día (abiertas ese día, cerradas ese día o que siguen abiertas) de los usuarios dados. */
    public function ofDay(array $userIds, string $from, string $to): Collection
    {
        return $this->session->newQuery()->with(self::RELATIONS)
            ->whereIn('user_id', $userIds)
            ->where(fn ($query) => $query->whereBetween('opened_at', [$from, $to])->orWhereBetween('closed_at', [$from, $to])->orWhere('status', CashSession::STATUS_OPEN))
            ->orderBy('opened_at')
            ->get();
    }

    /** Historial de cajas cerradas (`status` all para incluir la abierta); `differences` solo las que no cuadraron. */
    public function history(array $userIds, int $limit, ?string $userId, string $from, string $to, string $status, bool $differences): LengthAwarePaginator
    {
        return $this->session->newQuery()->with(self::RELATIONS)
            ->whereIn('user_id', $userIds)
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($differences, fn ($query) => $query->where('difference', '!=', 0))
            ->whereBetween('opened_at', [$from, $to])
            ->orderByDesc('opened_at')
            ->paginate($limit);
    }

    /** Los ids de quienes tienen caja en esas rutas (asignados) más el propio usuario: las cajas que puede ver y liquidar. */
    public function visibleUserIds(array $routeIds, string $selfId): array
    {
        return $this->collectorsOf($routeIds)->pluck('user_id')->map(fn ($id) => (string) $id)->push($selfId)->unique()->values()->all();
    }

    /** Cobradores asignados a las rutas (los que pueden tener caja): [{ user_id, name, route_id, route, color }]. */
    public function collectorsOf(array $routeIds): \Illuminate\Support\Collection
    {
        return DB::table('collection_route_user')
            ->join('users', 'users.id', '=', 'collection_route_user.user_id')
            ->join('collection_routes', 'collection_routes.id', '=', 'collection_route_user.collection_route_id')
            ->whereIn('collection_route_user.collection_route_id', $routeIds)
            ->where('users.is_active', true)
            ->orderBy('collection_routes.name')->orderBy('users.name')
            ->get(['users.id as user_id', 'users.name', 'collection_routes.id as route_id', 'collection_routes.name as route', 'collection_routes.color']);
    }

    public function create(array $data): CashSession
    {
        return $this->session->newQuery()->create($data);
    }

    public function addTopUp(CashSession $session, array $data): CashSessionTopUp
    {
        return $session->topUps()->create($data);
    }

    public function close(CashSession $session, array $data): CashSession
    {
        $session->update($data);

        return $this->getById($session->id);
    }

    /**
     * La cuenta de lo que hizo `userId` en todas sus rutas entre `from` y `to` (más las recargas de la caja, si se da):
     * cobrado en efectivo y por otros medios (por medio), entregado en créditos (efectivo y otros) y gastos.
     */
    public function totals(string $userId, string $from, string $to, ?string $sessionId = null): array
    {
        $payments = DB::table('payments')
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.collected_by', $userId)
            ->where('payments.status', Payment::STATUS_VALID)->whereBetween('payments.recorded_at', [$from, $to])
            ->groupBy('payment_methods.id', 'payment_methods.name', 'payment_methods.is_system', 'payment_methods.logo_url')
            ->get(['payment_methods.id', 'payment_methods.name', 'payment_methods.is_system', 'payment_methods.logo_url', DB::raw('sum(payments.amount) as amount'), DB::raw('count(*) as count')]);

        $lent = DB::table('loan_disbursements')
            ->join('loans', 'loans.id', '=', 'loan_disbursements.loan_id')
            ->join('payment_methods', 'payment_methods.id', '=', 'loan_disbursements.payment_method_id')
            ->where('loans.created_by', $userId)
            ->whereIn('loans.status', [Loan::STATUS_ACTIVE, Loan::STATUS_RENEWED, Loan::STATUS_PAID])
            ->whereBetween('loans.created_at', [$from, $to])
            ->groupBy('payment_methods.is_system')
            ->get(['payment_methods.is_system', DB::raw('sum(loan_disbursements.amount) as amount'), DB::raw('count(distinct loans.id) as loans')]);

        // Solo lo pagado en efectivo sale de la caja; lo pagado con Nequi u otro medio va aparte.
        $expenses = DB::table('expenses')
            ->join('expense_payments', 'expense_payments.expense_id', '=', 'expenses.id')
            ->join('payment_methods', 'payment_methods.id', '=', 'expense_payments.payment_method_id')
            ->where('expenses.spent_by', $userId)->where('expenses.status', 'valid')
            ->whereBetween('expenses.recorded_at', [$from, $to])
            ->selectRaw('coalesce(sum(case when payment_methods.is_system then expense_payments.amount else 0 end), 0) as cash, coalesce(sum(case when payment_methods.is_system then 0 else expense_payments.amount end), 0) as other, count(distinct expenses.id) as count')
            ->first();

        $cash = $payments->firstWhere('is_system', true);
        $lentCash = $lent->firstWhere('is_system', true);

        return [
            'cash_collected' => (int) ($cash->amount ?? 0),
            'cash_payments' => (int) ($cash->count ?? 0),
            'other_collected' => (int) $payments->where('is_system', false)->sum('amount'),
            'other_methods' => $payments->where('is_system', false)->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'logo_url' => $row->logo_url, 'amount' => (int) $row->amount, 'count' => (int) $row->count])->values()->all(),
            'lent_cash' => (int) ($lentCash->amount ?? 0),
            'lent_other' => (int) $lent->where('is_system', false)->sum('amount'),
            'loans' => (int) $lent->sum('loans'),
            'expenses' => (int) $expenses->cash,
            'expenses_other' => (int) $expenses->other,
            'expenses_count' => (int) $expenses->count,
            'top_ups' => $sessionId ? (int) DB::table('cash_session_top_ups')->where('cash_session_id', $sessionId)->sum('amount') : 0,
        ];
    }
}
