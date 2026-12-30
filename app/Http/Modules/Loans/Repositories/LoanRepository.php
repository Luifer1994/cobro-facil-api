<?php

namespace App\Http\Modules\Loans\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Loans\Models\Loan;
use App\Support\Country;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LoanRepository extends BaseRepository
{
    private const LIST_RELATIONS = ['client:id,name,document_number,phone,photo_url,pay_score,on_time_pct', 'route:id,name,color', 'installments'];

    public function __construct(protected Loan $loan)
    {
        parent::__construct($loan);
    }

    /**
     * Créditos de la ruta. filter: active | pending | late | mora | paid | renewed | rejected | all.
     * late y mora salen de las cuotas vencidas a `today` contra el umbral de mora del negocio.
     */
    /**
     * `$extra`: date_by (start|end), date_from, date_to (días del negocio), frequency y origin (new|renewal).
     */
    public function getAll(string $routeId, int $limit, ?string $search, string $filter, string $today, int $overdueAfter, array $extra = []): LengthAwarePaginator
    {
        $overdue = fn ($query) => $query->where('due_date', '<', $today)->whereColumn('paid', '<', 'amount');
        $dateColumn = ($extra['date_by'] ?? 'start') === 'end' ? 'end_date' : 'start_date';

        return $this->loan->newQuery()
            ->with(self::LIST_RELATIONS)
            ->where('collection_route_id', $routeId)
            ->when($filter === 'active', fn ($query) => $query->where('status', Loan::STATUS_ACTIVE))
            ->when($filter === 'late', fn ($query) => $query->where('status', Loan::STATUS_ACTIVE)
                ->whereHas('installments', $overdue)
                ->whereHas('installments', $overdue, '<', max(1, $overdueAfter)))
            ->when($filter === 'mora', fn ($query) => $query->where('status', Loan::STATUS_ACTIVE)
                ->whereHas('installments', $overdue, '>=', max(1, $overdueAfter)))
            ->when(in_array($filter, ['pending', 'paid', 'renewed', 'rejected'], true), fn ($query) => $query->where('status', $filter))
            ->when($search, fn ($query) => $this->search($query, $search))
            ->when($extra['date_from'] ?? null, fn ($query, $from) => $query->whereDate($dateColumn, '>=', $from))
            ->when($extra['date_to'] ?? null, fn ($query, $to) => $query->whereDate($dateColumn, '<=', $to))
            ->when($extra['frequency'] ?? null, fn ($query, $frequency) => $query->where('frequency', $frequency))
            ->when(($extra['origin'] ?? null) === 'new', fn ($query) => $query->whereNull('renewed_from_id'))
            ->when(($extra['origin'] ?? null) === 'renewal', fn ($query) => $query->whereNotNull('renewed_from_id'))
            ->orderByDesc('number')
            ->paginate($limit);
    }

    /**
     * Cifras de la ruta: capital prestado y lo que falta por cobrar de los activos, lo vencido, los que esperan aprobación
     * y lo descontado en cargos (seguro, papelería…) de los créditos entregados, en total y por cargo.
     */
    public function summary(string $routeId, string $today): array
    {
        $active = $this->installmentsOf($routeId, [Loan::STATUS_ACTIVE]);

        return [
            'lent' => (int) $this->loan->newQuery()->where('collection_route_id', $routeId)->where('status', Loan::STATUS_ACTIVE)->sum('amount'),
            'outstanding' => (int) (clone $active)->sum(DB::raw('loan_installments.amount - loan_installments.paid')),
            'overdue' => (int) (clone $active)->where('loan_installments.due_date', '<', $today)->sum(DB::raw('loan_installments.amount - loan_installments.paid')),
            'active' => $this->loan->newQuery()->where('collection_route_id', $routeId)->where('status', Loan::STATUS_ACTIVE)->count(),
            'pending' => $this->loan->newQuery()->where('collection_route_id', $routeId)->where('status', Loan::STATUS_PENDING)->count(),
            'charges' => (int) $this->loan->newQuery()->where('collection_route_id', $routeId)->whereIn('status', Loan::DELIVERED_STATUSES)->sum('charges_total'),
            'charges_by_name' => $this->loan->newQuery()
                ->join('loan_charges', 'loan_charges.loan_id', '=', 'loans.id')
                ->where('loans.collection_route_id', $routeId)
                ->whereIn('loans.status', Loan::DELIVERED_STATUSES)
                ->groupBy('loan_charges.name')
                ->orderBy('loan_charges.name')
                ->selectRaw('loan_charges.name as name, sum(loan_charges.amount) as amount, count(*) as loans')
                ->get()
                ->map(fn ($row) => ['name' => $row->name, 'amount' => (int) $row->amount, 'loans' => (int) $row->loans])
                ->all(),
        ];
    }

    /** Dinero en la calle de la ruta: lo que falta por cobrar de los créditos activos y por aprobar. */
    public function portfolio(string $routeId, ?string $exceptLoanId = null): int
    {
        return (int) $this->installmentsOf($routeId, Loan::OPEN_STATUSES)
            ->when($exceptLoanId, fn ($query) => $query->where('loans.id', '!=', $exceptLoanId))
            ->sum(DB::raw('loan_installments.amount - loan_installments.paid'));
    }

    public function getById(string $id): ?Loan
    {
        return $this->loan->newQuery()
            ->with([
                'client:id,name,document_number,phone,photo_url,address,neighborhood,is_blocked,latitude,longitude,pay_score,on_time_pct',
                'route:id,name,color',
                'installments',
                'charges',
                'disbursements.paymentMethod:id,name,is_system',
                'creator:id,name',
                'reviewer:id,name',
                'renewedFrom:id,number',
                'renewal:id,number,renewed_from_id',
            ])
            ->where('id', $id)
            ->first();
    }

    public function routeOf(string $id): ?string
    {
        return $this->loan->newQuery()->where('id', $id)->value('collection_route_id');
    }

    /**
     * Los créditos activos de la ruta con el cliente (casa y pin) y sus cuotas: la ruta del día sale de aquí.
     * `alsoIds`: los que se cobraron hoy y ya quedaron pagados, para que sigan en la lista como visitados.
     */
    public function getActiveForDay(string $routeId, array $alsoIds = []): Collection
    {
        return $this->loan->newQuery()
            ->with(['client:id,name,document_number,phone,photo_url,address,neighborhood,latitude,longitude,pay_score,on_time_pct', 'installments'])
            ->where('collection_route_id', $routeId)
            ->where(fn ($query) => $query->where('status', Loan::STATUS_ACTIVE)
                ->when($alsoIds !== [], fn ($inner) => $inner->orWhereIn('id', $alsoIds)))
            ->get();
    }

    /** Todos los créditos del cliente, en cualquier ruta: así se ve si ya debe en otra. */
    public function getByClient(string $clientId): Collection
    {
        return $this->loan->newQuery()
            ->with(['route:id,name,color', 'installments', 'renewal:id,renewed_from_id,number,renewal_balance,status'])
            ->where('client_id', $clientId)
            ->orderByDesc('number')
            ->get();
    }

    public function findOpenForClientInRoute(string $clientId, string $routeId, array $exceptLoanIds = []): ?Loan
    {
        return $this->loan->newQuery()
            ->where('client_id', $clientId)
            ->where('collection_route_id', $routeId)
            ->whereIn('status', Loan::OPEN_STATUSES)
            ->when($exceptLoanIds !== [], fn ($query) => $query->whereNotIn('id', $exceptLoanIds))
            ->first();
    }

    /**
     * Guarda el crédito con su plan de cuotas, sus cargos y las partes de la entrega en una sola transacción.
     * `prepared`: lo que arma PrepareLoanService (installments, charges, disbursements) · `renewed`: el anterior que queda renovado.
     * Con el cliente bloqueado se vuelve a revisar todo lo que pudo cambiar (DomainException); si el mismo crédito ya entró
     * por otro envío del celular, devuelve ese.
     */
    public function createWithInstallments(array $attributes, array $prepared, ?Loan $renewed = null): Loan
    {
        return DB::transaction(function () use ($attributes, $prepared, $renewed) {
            $this->lockClient($attributes['client_id']);
            if (! empty($attributes['id']) && ($existing = $this->loan->newQuery()->where('id', $attributes['id'])->first())) {
                return $existing;
            }
            $this->ensureNoOpenLoan($attributes, array_filter([$attributes['renewed_from_id'] ?? null]));
            $this->lockRenewed($renewed, $attributes);
            $loan = $this->loan->newQuery()->create($attributes);
            $this->saveDetails($loan, $prepared);
            $renewed?->update(['status' => Loan::STATUS_RENEWED, 'closed_at' => now()]);

            return $loan->refresh();
        });
    }

    /** Al aprobar: el plan se vuelve a armar desde ese día y, si es una renovación, el anterior queda cerrado. */
    public function activate(Loan $loan, array $attributes, array $prepared, ?Loan $renewed): Loan
    {
        return DB::transaction(function () use ($loan, $attributes, $prepared, $renewed) {
            $this->lockClient($loan->client_id);
            $this->lockPending($loan);
            $this->ensureNoOpenLoan($attributes, array_filter([$loan->id, $renewed?->id]));
            $this->lockRenewed($renewed, $attributes);
            $loan->installments()->delete();
            $loan->charges()->delete();
            $loan->disbursements()->delete();
            $this->saveDetails($loan, $prepared);
            $loan->update($attributes);
            $renewed?->update(['status' => Loan::STATUS_RENEWED, 'closed_at' => now()]);

            return $loan->refresh();
        });
    }

    /** Rechaza uno por aprobar. Si otra persona ya lo revisó, falla con DomainException. */
    public function reject(Loan $loan, array $attributes): Loan
    {
        return DB::transaction(function () use ($loan, $attributes) {
            $this->lockPending($loan);
            $loan->update($attributes);

            return $loan->refresh();
        });
    }

    /**
     * Un crédito a la vez por cliente. El orden siempre es cliente → crédito → cuotas, para que dos personas nunca se queden
     * esperando la una a la otra. `no key update` no frena los pagos, que solo hacen referencia al cliente.
     */
    private function lockClient(string $clientId): void
    {
        Client::query()->where('id', $clientId)->lock('for no key update')->value('id');
    }

    private function lockPending(Loan $loan): void
    {
        if ($this->loan->newQuery()->where('id', $loan->id)->lockForUpdate()->value('status') !== Loan::STATUS_PENDING) {
            throw new \DomainException('Este crédito ya no está por aprobar.');
        }
    }

    private function ensureNoOpenLoan(array $attributes, array $exceptLoanIds): void
    {
        $open = $this->findOpenForClientInRoute($attributes['client_id'], $attributes['collection_route_id'], array_values($exceptLoanIds));
        if ($open) {
            throw new \DomainException("El cliente ya tiene el crédito {$open->code()} abierto en esta ruta.");
        }
    }

    /** El que se renueva tiene que seguir activo y deber lo mismo que se descontó: pudo entrar un pago mientras tanto. */
    private function lockRenewed(?Loan $renewed, array $attributes): void
    {
        if (! $renewed) {
            return;
        }
        $status = $this->loan->newQuery()->where('id', $renewed->id)->lockForUpdate()->value('status');
        $balance = (int) $renewed->installments()->reorder()->sum(DB::raw('amount - paid'));
        if ($status !== Loan::STATUS_ACTIVE || $balance !== (int) $attributes['renewal_balance']) {
            throw new \DomainException("El saldo del crédito {$renewed->code()} cambió mientras lo renovabas. Vuelve a intentarlo.");
        }
    }

    private function saveDetails(Loan $loan, array $prepared): void
    {
        $loan->installments()->createMany($prepared['installments']);
        $loan->charges()->createMany($prepared['charges'] ?? []);
        $loan->disbursements()->createMany($prepared['disbursements'] ?? []);
    }

    private function installmentsOf(string $routeId, array $statuses): Builder
    {
        return $this->loan->newQuery()
            ->join('loan_installments', 'loan_installments.loan_id', '=', 'loans.id')
            ->where('loans.collection_route_id', $routeId)
            ->whereIn('loans.status', $statuses);
    }

    private function search(Builder $query, string $search): void
    {
        $digits = preg_replace('/\D/', '', $search);
        $document = Country::current()->cleanDocument($search);
        $query->where(function ($inner) use ($search, $digits, $document) {
            $inner->whereHas('client', fn ($client) => $client->where('name', 'ilike', "%{$search}%"));
            if ($document !== '') {
                $inner->orWhereHas('client', fn ($client) => $client->where('document_number', 'like', "%{$document}%"));
            }
            if ($digits !== '') {
                $inner->orWhere('number', (int) $digits);
            }
        });
    }
}
