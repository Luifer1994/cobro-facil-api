<?php

namespace App\Http\Modules\Sync\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Expenses\Models\Expense;
use App\Http\Modules\Expenses\Models\ExpenseCategory;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Http\Modules\Payments\Models\Payment;
use App\Http\Modules\Payments\Models\VisitNote;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Http\Modules\Sync\Models\SyncDeletion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Las consultas del pull: por tabla, lo que cambió después del cursor (`sync_version > cursor`), ya asentado (`updated_at`
 * antes de `settled`), en orden de versión y hasta `limit`. Cada una usa el índice (ruta, versión) o (versión).
 * También trae registros por id para responder el push con la versión del servidor.
 */
class SyncChangeRepository extends BaseRepository
{
    public const LOAN_RELATIONS = [
        'client:id,name,document_number,phone,photo_url,address,neighborhood,pay_score,on_time_pct',
        'route:id,name,color',
        'installments',
        'charges',
        'disbursements.paymentMethod:id,name,is_system',
        'creator:id,name',
        'reviewer:id,name',
        'renewedFrom:id,number',
        'renewal:id,number,renewed_from_id',
    ];

    public const PAYMENT_RELATIONS = [
        'paymentMethod:id,name,is_system',
        'client:id,name,document_number,phone',
        'loan:id,number,installments_count',
        'collector:id,name',
        'voider:id,name',
        'allocations.installment:id,number,due_date',
    ];

    public const EXPENSE_RELATIONS = ['category:id,name,icon', 'spender:id,name', 'voider:id,name', 'payments.paymentMethod:id,name,is_system,logo_url'];

    public function __construct(protected Loan $loan)
    {
        parent::__construct($loan);
    }

    /** El último valor que entregó la secuencia (si el cursor del celular es mayor, la base se reinició). */
    public function lastVersion(): int
    {
        return (int) (DB::selectOne('select last_value from sync_version_seq')->last_value ?? 0);
    }

    public function loans(string $routeId, int $cursor, int $limit, string $settled): Collection
    {
        return $this->changed(Loan::query()->with(self::LOAN_RELATIONS)->where('collection_route_id', $routeId), $cursor, $limit, $settled);
    }

    /** Clientes con un crédito en la ruta o creados por el usuario. */
    public function clients(string $routeId, string $userId, int $cursor, int $limit, string $settled): Collection
    {
        $query = Client::query()->where(fn (Builder $scope) => $scope
            ->whereExists(fn ($loans) => $loans->selectRaw('1')->from('loans')->whereColumn('loans.client_id', 'clients.id')->where('loans.collection_route_id', $routeId))
            ->orWhere('created_by', $userId));

        return $this->changed($query, $cursor, $limit, $settled);
    }

    /** Todos los del negocio: para quien tiene el módulo de clientes (los encuentra y les presta también sin señal). */
    public function allClients(int $cursor, int $limit, string $settled): Collection
    {
        return $this->changed(Client::query(), $cursor, $limit, $settled);
    }

    public function payments(string $routeId, int $cursor, int $limit, string $settled, string $since): Collection
    {
        return $this->changed(
            Payment::query()->with(self::PAYMENT_RELATIONS)->where('collection_route_id', $routeId)->where('recorded_at', '>=', $since),
            $cursor, $limit, $settled,
        );
    }

    public function visits(string $routeId, int $cursor, int $limit, string $settled, string $since): Collection
    {
        return $this->changed(CollectionVisit::query()->where('collection_route_id', $routeId)->where('recorded_at', '>=', $since), $cursor, $limit, $settled);
    }

    public function expenses(string $routeId, int $cursor, int $limit, string $settled, string $since): Collection
    {
        return $this->changed(
            Expense::query()->with(self::EXPENSE_RELATIONS)->where('collection_route_id', $routeId)->where('recorded_at', '>=', $since),
            $cursor, $limit, $settled,
        );
    }

    public function expenseCategories(int $cursor, int $limit, string $settled): Collection
    {
        return $this->changed(ExpenseCategory::query(), $cursor, $limit, $settled);
    }

    public function paymentMethods(int $cursor, int $limit, string $settled): Collection
    {
        return $this->changed(PaymentMethod::query()->with(['owner:id,name', 'users:id,name']), $cursor, $limit, $settled);
    }

    public function settings(int $cursor, int $limit, string $settled): Collection
    {
        return $this->changed(BusinessSetting::query(), $cursor, $limit, $settled);
    }

    public function routes(string $routeId, int $cursor, int $limit, string $settled): Collection
    {
        return $this->changed(CollectionRoute::query()->where('id', $routeId), $cursor, $limit, $settled);
    }

    /** Las cajas del propio usuario (la caja es suya, no de la ruta): la abierta y las de los últimos días, también sin señal. */
    public function cashSessions(string $userId, int $cursor, int $limit, string $settled, string $since): Collection
    {
        return $this->changed(
            CashSession::query()->with(['topUps:id,cash_session_id,amount,payment_method_id', 'accounts.paymentMethod:id,is_system'])->where('user_id', $userId)
                ->where(fn (Builder $scope) => $scope->where('status', CashSession::STATUS_OPEN)->orWhere('opened_at', '>=', $since)),
            $cursor, $limit, $settled,
        );
    }

    public function visitNotes(int $cursor, int $limit, string $settled): Collection
    {
        return $this->changed(VisitNote::query(), $cursor, $limit, $settled);
    }

    /** Borrados de la ruta o del negocio (sin ruta). */
    public function deletions(string $routeId, int $cursor, int $limit, string $settled): Collection
    {
        return SyncDeletion::query()
            ->where('sync_version', '>', $cursor)
            ->where('created_at', '<=', $settled)
            ->where(fn (Builder $scope) => $scope->whereNull('collection_route_id')->orWhere('collection_route_id', $routeId))
            ->orderBy('sync_version')
            ->limit($limit)
            ->get();
    }

    public function clientsByIds(array $ids): Collection
    {
        return $ids === [] ? collect() : Client::query()->whereIn('id', array_values(array_unique($ids)))->get();
    }

    public function loansByIds(array $ids): Collection
    {
        return $ids === [] ? collect() : Loan::query()->with(self::LOAN_RELATIONS)->whereIn('id', array_values(array_unique(array_filter($ids))))->get();
    }

    public function paymentsByIds(array $ids): Collection
    {
        return Payment::query()->with(self::PAYMENT_RELATIONS)->whereIn('id', $ids)->get();
    }

    public function visitsByIds(array $ids): Collection
    {
        return CollectionVisit::query()->whereIn('id', $ids)->get();
    }

    public function expensesByIds(array $ids): Collection
    {
        return Expense::query()->with(self::EXPENSE_RELATIONS)->whereIn('id', $ids)->get();
    }

    public function visitNotesByIds(array $ids): Collection
    {
        return VisitNote::query()->whereIn('id', $ids)->get();
    }

    private function changed(Builder $query, int $cursor, int $limit, string $settled): Collection
    {
        return $query
            ->where($query->getModel()->getTable().'.sync_version', '>', $cursor)
            ->where($query->getModel()->getTable().'.updated_at', '<=', $settled)
            ->orderBy($query->getModel()->getTable().'.sync_version')
            ->limit($limit)
            ->get();
    }
}
