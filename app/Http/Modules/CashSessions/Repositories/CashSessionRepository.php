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
    private const RELATIONS = ['collector:id,name,phone', 'route:id,name,color', 'opener:id,name', 'closer:id,name', 'topUps.creator:id,name', 'topUps.paymentMethod:id,name', 'accounts.paymentMethod:id,name,is_system,logo_url', 'accounts.deliveredTo:id,name'];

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

    /** Abre la caja con la base de cada cuenta, todo o nada. */
    public function open(array $data, array $accounts): CashSession
    {
        return DB::transaction(function () use ($data, $accounts) {
            $session = $this->session->newQuery()->create($data);
            $this->saveAccounts($session, $accounts);
            $session->touchSync();

            return $session;
        });
    }

    /**
     * Corre `work` con la caja bloqueada y todavía abierta: liquidar y recargar se esperan entre sí, así ninguna recarga
     * queda por fuera de la cuenta ni se liquida dos veces. Si ya se cerró, falla con DomainException.
     */
    public function whileOpen(CashSession $session, callable $work): mixed
    {
        return DB::transaction(function () use ($session, $work) {
            if ($this->session->newQuery()->where('id', $session->id)->lockForUpdate()->value('status') !== CashSession::STATUS_OPEN) {
                throw new \DomainException('Esa caja ya está cerrada.');
            }

            return $work();
        });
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
     * Las cuentas que tiene en sus manos `userId`: el efectivo y sus cuentas personales activas (p. ej. su Nequi).
     *
     * @return \Illuminate\Support\Collection<int, object{id:string, name:string, is_system:bool, logo_url:?string}>
     */
    public function handAccountsOf(string $userId): \Illuminate\Support\Collection
    {
        return DB::table('payment_methods')
            ->where(fn ($query) => $query->where('is_system', true)->orWhere(fn ($own) => $own->where('owner_id', $userId)->where('is_active', true)))
            ->orderByDesc('is_system')->orderBy('sort')->orderBy('name')
            ->get(['id', 'name', 'is_system', 'logo_url']);
    }

    /** Lo que le quedó en cada cuenta al liquidar su última caja (sugerencia de base para la siguiente): [method_id => monto]. */
    public function lastKept(string $userId): array
    {
        $last = $this->session->newQuery()->where('user_id', $userId)->where('status', CashSession::STATUS_CLOSED)->orderByDesc('closed_at')->first();

        return $last ? DB::table('cash_session_accounts')->where('cash_session_id', $last->id)->where('kept', '>', 0)->pluck('kept', 'payment_method_id')->map(fn ($v) => (int) $v)->all() : [];
    }

    public function saveAccounts(CashSession $session, array $rows): void
    {
        foreach ($rows as $row) {
            $session->accounts()->updateOrCreate(['payment_method_id' => $row['payment_method_id']], $row);
        }
    }

    /**
     * La cuenta de lo que hizo `userId` en todas sus rutas entre `from` y `to`, por cuenta. En sus manos (efectivo y sus
     * cuentas personales): base + recargas + cobrado − prestado − gastado = lo que debería tener en cada una. Lo cobrado en
     * cuentas del negocio va aparte (`other_methods`): llegó directo al negocio. Con `sessionId` suma la base y las recargas.
     * Las claves de siempre (cash_collected, lent_cash, expenses, top_ups) son la suma de lo que está en sus manos.
     */
    public function totals(string $userId, string $from, string $to, ?string $sessionId = null): array
    {
        $byMethod = fn ($query) => $query->groupBy('payment_methods.id', 'payment_methods.name', 'payment_methods.is_system', 'payment_methods.owner_id', 'payment_methods.logo_url');
        $methodColumns = ['payment_methods.id', 'payment_methods.name', 'payment_methods.is_system', 'payment_methods.owner_id', 'payment_methods.logo_url'];

        $payments = $byMethod(DB::table('payments')
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.collected_by', $userId)
            ->where('payments.status', Payment::STATUS_VALID)->whereBetween('payments.recorded_at', [$from, $to]))
            ->get([...$methodColumns, DB::raw('sum(payments.amount) as amount'), DB::raw('count(*) as count')]);

        $lent = $byMethod(DB::table('loan_disbursements')
            ->join('loans', 'loans.id', '=', 'loan_disbursements.loan_id')
            ->join('payment_methods', 'payment_methods.id', '=', 'loan_disbursements.payment_method_id')
            ->where('loans.created_by', $userId)->whereIn('loans.status', Loan::DELIVERED_STATUSES)
            ->whereBetween(DB::raw(Loan::DELIVERED_AT), [$from, $to]))
            ->get([...$methodColumns, DB::raw('sum(loan_disbursements.amount) as amount')]);
        $loans = DB::table('loans')->where('created_by', $userId)->whereIn('status', Loan::DELIVERED_STATUSES)->whereBetween(DB::raw(Loan::DELIVERED_AT), [$from, $to])->count();

        $spent = $byMethod(DB::table('expense_payments')
            ->join('expenses', 'expenses.id', '=', 'expense_payments.expense_id')
            ->join('payment_methods', 'payment_methods.id', '=', 'expense_payments.payment_method_id')
            ->where('expenses.spent_by', $userId)->where('expenses.status', 'valid')
            ->whereBetween('expenses.recorded_at', [$from, $to]))
            ->get([...$methodColumns, DB::raw('sum(expense_payments.amount) as amount')]);
        $expensesCount = DB::table('expenses')->where('spent_by', $userId)->where('status', 'valid')->whereBetween('recorded_at', [$from, $to])->count();

        $cashId = (string) DB::table('payment_methods')->where('is_system', true)->value('id');
        $bases = $sessionId ? DB::table('cash_session_accounts')->where('cash_session_id', $sessionId)->pluck('base_amount', 'payment_method_id')->all() : [];
        $topUps = $sessionId
            ? DB::table('cash_session_top_ups')->where('cash_session_id', $sessionId)->get(['payment_method_id', 'amount'])
                ->groupBy(fn ($row) => (string) ($row->payment_method_id ?? $cashId))->map(fn ($rows) => (int) $rows->sum('amount'))->all()
            : [];

        $held = fn ($row) => (bool) $row->is_system || (string) $row->owner_id === $userId;
        $sumOf = fn ($rows, $id) => (int) ($rows->firstWhere('id', $id)->amount ?? 0);

        // Cuentas: el efectivo siempre, las que tienen base o recargas y las personales con movimiento.
        $ids = collect([$cashId, ...array_keys($bases), ...array_keys($topUps)])
            ->merge($payments->filter($held)->pluck('id'))->merge($lent->filter($held)->pluck('id'))->merge($spent->filter($held)->pluck('id'))
            ->map(fn ($id) => (string) $id)->filter()->unique()->values();
        $methods = DB::table('payment_methods')->whereIn('id', $ids)->get(['id', 'name', 'is_system', 'logo_url'])->keyBy(fn ($row) => (string) $row->id);

        $accounts = $ids->map(function ($id) use ($methods, $bases, $topUps, $payments, $lent, $spent, $sumOf) {
            $method = $methods->get($id);
            $row = [
                'payment_method_id' => $id,
                'name' => $method->name ?? 'Cuenta',
                'is_system' => (bool) ($method->is_system ?? false),
                'logo_url' => $method->logo_url ?? null,
                'base' => (int) ($bases[$id] ?? 0),
                'top_ups' => (int) ($topUps[$id] ?? 0),
                'collected' => $sumOf($payments, $id),
                'lent' => $sumOf($lent, $id),
                'expenses' => $sumOf($spent, $id),
            ];
            $row['expected'] = $row['base'] + $row['top_ups'] + $row['collected'] - $row['lent'] - $row['expenses'];

            return $row;
        })->sortBy(fn ($row) => [$row['is_system'] ? 0 : 1, $row['name']])->values();

        $business = fn ($rows) => $rows->reject($held);
        $inHands = $payments->filter($held);

        return [
            'accounts' => $accounts->all(),
            'cash_collected' => (int) $accounts->sum('collected'),
            'cash_payments' => (int) $inHands->sum('count'),
            'other_collected' => (int) $business($payments)->sum('amount'),
            'other_methods' => $business($payments)->map(fn ($row) => ['id' => $row->id, 'name' => $row->name, 'logo_url' => $row->logo_url, 'amount' => (int) $row->amount, 'count' => (int) $row->count])->values()->all(),
            'lent_cash' => (int) $accounts->sum('lent'),
            'lent_other' => (int) $business($lent)->sum('amount'),
            'loans' => $loans,
            'expenses' => (int) $accounts->sum('expenses'),
            'expenses_other' => (int) $business($spent)->sum('amount'),
            'expenses_count' => $expensesCount,
            'top_ups' => (int) $accounts->sum('top_ups'),
        ];
    }
}
