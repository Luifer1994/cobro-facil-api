<?php

namespace App\Http\Modules\Payments\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Models\LoanInstallment;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Http\Modules\Payments\Models\Payment;
use App\Support\Country;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PaymentRepository extends BaseRepository
{
    private const RECEIPT_RELATIONS = [
        'loan.installments',
        'client:id,name,document_number,phone',
        'paymentMethod:id,name,is_system',
        'collector:id,name',
        'voider:id,name',
        'allocations.installment:id,number,due_date',
    ];

    public function __construct(protected Payment $payment, protected CollectionVisit $visit)
    {
        parent::__construct($payment);
    }

    public function getById(string $id): ?Payment
    {
        return $this->payment->newQuery()->with(self::RECEIPT_RELATIONS)->where('id', $id)->first();
    }

    /** Pagos de la ruta entre dos instantes (el día del negocio ya pasado a UTC). status: valid | voided | all. */
    public function getAll(string $routeId, string $from, string $to, int $limit, ?string $search, ?string $methodId, string $status): LengthAwarePaginator
    {
        return $this->ofDay($routeId, $from, $to)
            ->with(['client:id,name,document_number', 'loan:id,number,installments_count', 'paymentMethod:id,name,is_system', 'collector:id,name', 'allocations.installment:id,number'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($methodId, fn ($query) => $query->where('payment_method_id', $methodId))
            ->when($search, fn ($query) => $query->whereHas('client', function ($client) use ($search) {
                $document = Country::current()->cleanDocument($search);
                $client->where('name', 'ilike', "%{$search}%")
                    ->when($document !== '', fn ($inner) => $inner->orWhere('document_number', 'like', "%{$document}%"));
            }))
            ->orderByDesc('recorded_at')
            ->paginate($limit);
    }

    /** Lo cobrado en el día por medio de pago (solo pagos válidos), con cuántos traen foto, y los anulados. */
    public function summary(string $routeId, string $from, string $to): array
    {
        $methods = $this->ofDay($routeId, $from, $to)
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.status', Payment::STATUS_VALID)
            ->groupBy('payment_methods.id', 'payment_methods.name', 'payment_methods.is_system')
            ->orderByDesc(DB::raw('sum(payments.amount)'))
            ->selectRaw('payment_methods.id as id, payment_methods.name as name, payment_methods.is_system as is_system, sum(payments.amount) as amount, count(*) as count, count(payments.evidence_url) as with_evidence')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'is_system' => (bool) $row->is_system,
                'amount' => (int) $row->amount,
                'count' => (int) $row->count,
                'with_evidence' => (int) $row->with_evidence,
            ])
            ->all();

        return [
            'total' => array_sum(array_column($methods, 'amount')),
            'count' => array_sum(array_column($methods, 'count')),
            'voided' => $this->ofDay($routeId, $from, $to)->where('status', Payment::STATUS_VOIDED)->count(),
            'methods' => $methods,
        ];
    }

    public function getByLoan(string $loanId): Collection
    {
        return $this->payment->newQuery()
            ->with(['paymentMethod:id,name,is_system', 'collector:id,name', 'allocations.installment:id,number'])
            ->where('loan_id', $loanId)
            ->orderByDesc('recorded_at')
            ->get();
    }

    /** Pagos válidos del día por crédito: cuánto y cuándo fue el último. */
    public function paidByLoanOnDay(string $routeId, string $from, string $to): array
    {
        return $this->ofDay($routeId, $from, $to)
            ->where('status', Payment::STATUS_VALID)
            ->groupBy('loan_id')
            ->selectRaw('loan_id, sum(amount) as amount, max(recorded_at) as last_at')
            ->get()
            ->keyBy('loan_id')
            ->map(fn ($row) => ['amount' => (int) $row->amount, 'at' => $row->last_at])
            ->all();
    }

    /** El último "no pagó" del día por crédito. */
    public function visitsByLoanOnDay(string $routeId, string $from, string $to): array
    {
        return $this->visit->newQuery()
            ->where('collection_route_id', $routeId)
            ->whereBetween('recorded_at', [$from, $to])
            ->orderBy('recorded_at')
            ->get(['loan_id', 'reason', 'recorded_at'])
            ->keyBy('loan_id')
            ->map(fn ($visit) => ['reason' => $visit->reason, 'at' => $visit->recorded_at])
            ->all();
    }

    /** Las partes de un cobro pagado con varios medios. */
    public function getGroup(string $groupId): Collection
    {
        return $this->payment->newQuery()->with(['paymentMethod:id,name,is_system', 'allocations.installment:id,number,due_date'])
            ->where('group_id', $groupId)->where('status', Payment::STATUS_VALID)->orderBy('created_at')->get();
    }

    public function visitExists(string $id): bool
    {
        return $this->visit->newQuery()->where('id', $id)->exists();
    }

    public function createVisit(array $attributes): CollectionVisit
    {
        return $this->visit->newQuery()->create($attributes);
    }

    /**
     * Guarda el pago y lo aplica a las cuotas en una sola transacción, con el crédito y sus cuotas bloqueados. Si mientras
     * tanto llegó el mismo pago (el celular lo reenvió) devuelve ese; si otra persona cobró y una cuota ya no alcanza, o el
     * crédito se cerró, falla con DomainException y no guarda nada.
     * `allocations`: [número de cuota => monto]. Si el crédito queda en cero pasa a pagado.
     */
    public function record(Loan $loan, array $attributes, array $allocations): Payment
    {
        return DB::transaction(function () use ($loan, $attributes, $allocations) {
            $status = Loan::query()->where('id', $loan->id)->lockForUpdate()->value('status');
            $existing = $this->payment->newQuery()->where('id', $attributes['id'])->first();
            if ($existing) {
                return $existing;
            }
            if ($status !== Loan::STATUS_ACTIVE) {
                throw new \DomainException('El crédito se cerró mientras cobrabas.');
            }
            $installments = LoanInstallment::query()->where('loan_id', $loan->id)->lockForUpdate()->get()->keyBy('number');

            foreach ($allocations as $number => $amount) {
                $installment = $installments->get($number);
                if (! $installment || $installment->amount - $installment->paid < $amount) {
                    throw new \DomainException('El saldo del crédito cambió mientras cobrabas.');
                }
            }

            $payment = $this->payment->newQuery()->create($attributes);
            foreach ($allocations as $number => $amount) {
                $installment = $installments->get($number);
                $installment->increment('paid', $amount);
                $payment->allocations()->create(['loan_installment_id' => $installment->id, 'amount' => $amount]);
            }

            if ($installments->every(fn ($installment) => $installment->paid >= $installment->amount)) {
                $loan->update(['status' => Loan::STATUS_PAID, 'closed_at' => now()]);
            } else {
                // Las cuotas viajan dentro del crédito: el celular tiene que volver a bajarlo.
                $loan->touchSync();
            }

            return $payment;
        });
    }

    /**
     * Anula: devuelve a cada cuota lo que el pago le había abonado y, si el crédito estaba pagado, vuelve a activo. Con el
     * crédito y el pago bloqueados: si otra persona ya lo anuló o el crédito se renovó, falla con DomainException.
     */
    public function void(Payment $payment, array $attributes): Payment
    {
        return DB::transaction(function () use ($payment, $attributes) {
            $loan = Loan::query()->where('id', $payment->loan_id)->lockForUpdate()->firstOrFail();
            if ($this->payment->newQuery()->where('id', $payment->id)->lockForUpdate()->value('status') !== Payment::STATUS_VALID) {
                throw new \DomainException('Este pago ya está anulado.');
            }
            if (! in_array($loan->status, [Loan::STATUS_ACTIVE, Loan::STATUS_PAID], true)) {
                throw new \DomainException("El crédito {$loan->code()} ya se cerró o se renovó: este pago no se puede anular.");
            }
            foreach ($payment->allocations as $allocation) {
                LoanInstallment::query()->where('id', $allocation->loan_installment_id)->lockForUpdate()->first()?->decrement('paid', $allocation->amount);
            }
            $payment->update($attributes);
            if ($loan->status === Loan::STATUS_PAID) {
                $loan->update(['status' => Loan::STATUS_ACTIVE, 'closed_at' => null]);
            } else {
                $loan->touchSync();
            }

            return $payment->refresh();
        });
    }

    private function ofDay(string $routeId, string $from, string $to): Builder
    {
        return $this->payment->newQuery()
            ->where('payments.collection_route_id', $routeId)
            ->whereBetween('payments.recorded_at', [$from, $to]);
    }
}
