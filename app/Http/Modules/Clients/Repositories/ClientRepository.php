<?php

namespace App\Http\Modules\Clients\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Clients\Models\Client;
use App\Support\Country;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClientRepository extends BaseRepository
{
    public function __construct(protected Client $client)
    {
        parent::__construct($client);
    }

    public function getAll(int $limit, ?string $search, ?bool $blocked, ?string $score = null): LengthAwarePaginator
    {
        return $this->client->newQuery()
            ->when($blocked !== null, fn ($query) => $query->where('is_blocked', $blocked))
            ->when($score, fn ($query) => $score === 'new' ? $query->whereNull('pay_score') : $query->where('pay_score', $score))
            ->when($search, function ($query) use ($search) {
                $digits = preg_replace('/\D/', '', $search);
                $document = Country::current()->cleanDocument($search);
                $query->where(function ($inner) use ($search, $digits, $document) {
                    $inner->where('name', 'ilike', "%{$search}%");
                    if ($document !== '') {
                        $inner->orWhere('document_number', 'like', "%{$document}%");
                    }
                    if ($digits !== '') {
                        $inner->orWhere('phone', 'like', "%{$digits}%");
                    }
                });
            })
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string $id): ?Client
    {
        return $this->client->newQuery()->with('creator:id,name')->where('id', $id)->first();
    }

    public function getByDocument(string $documentNumber): ?Client
    {
        return $this->client->newQuery()->with('creator:id,name')->where('document_number', $documentNumber)->first();
    }

    /** Guarda la casa solo si el cliente no tiene pin (si dos la marcan a la vez, gana la primera). Pasa por el modelo. */
    public function saveLocationIfMissing(string $id, array $location): bool
    {
        return DB::transaction(function () use ($id, $location) {
            $client = $this->client->newQuery()->where('id', $id)->whereNull('latitude')->lockForUpdate()->first();

            return $client ? $client->update($location) : false;
        });
    }

    /**
     * Las cuotas de los créditos del cliente que cuentan para cómo paga (activos, pagados y renovados) con el último
     * cobro válido que las tocó (`covered_at`): si quedó pagada, es cuando se terminó de pagar.
     */
    public function installmentsForHistory(string $clientId): Collection
    {
        $covered = DB::table('payment_allocations')
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->where('payments.client_id', $clientId)
            ->where('payments.status', 'valid')
            ->groupBy('payment_allocations.loan_installment_id')
            ->selectRaw('payment_allocations.loan_installment_id as installment_id, max(payments.recorded_at) as covered_at');

        return DB::table('loan_installments')
            ->join('loans', 'loans.id', '=', 'loan_installments.loan_id')
            ->leftJoinSub($covered, 'covered', 'covered.installment_id', '=', 'loan_installments.id')
            ->where('loans.client_id', $clientId)
            ->whereIn('loans.status', ['active', 'paid', 'renewed'])
            ->orderBy('loan_installments.due_date')
            ->get(['loan_installments.loan_id', 'loans.status as loan_status', 'loan_installments.due_date', 'loan_installments.amount', 'loan_installments.paid', 'covered.covered_at']);
    }

    /** Los cobros válidos del cliente entre dos instantes (UTC): cuándo y cuánto. */
    public function paymentsBetween(string $clientId, string $from, string $to): Collection
    {
        return DB::table('payments')
            ->where('client_id', $clientId)
            ->where('status', 'valid')
            ->whereBetween('recorded_at', [$from, $to])
            ->get(['recorded_at', 'amount']);
    }

    /** Las visitas en que no pagó entre dos instantes (UTC): cuándo. */
    public function noPayVisitsBetween(string $clientId, string $from, string $to): Collection
    {
        return DB::table('collection_visits')
            ->where('client_id', $clientId)
            ->whereBetween('recorded_at', [$from, $to])
            ->pluck('recorded_at');
    }

    /** Cuántos créditos tiene por estado (activo, pagado, renovado…) y el último cobro válido. */
    public function loanStats(string $clientId): array
    {
        $byStatus = DB::table('loans')->where('client_id', $clientId)->groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');
        $lastPayment = DB::table('payments')->where('client_id', $clientId)->where('status', 'valid')->max('recorded_at');

        return ['by_status' => $byStatus->map(fn ($total) => (int) $total)->all(), 'last_payment_at' => $lastPayment];
    }

    /**
     * Guarda el puntaje (App\Support\PayScore) solo si cambió: pasa por el modelo para que el cliente vuelva a bajar al
     * celular con su puntaje nuevo.
     */
    public function saveScore(string $id, array $evaluation): void
    {
        $client = $this->client->newQuery()->where('id', $id)->first();
        if (! $client) {
            return;
        }
        $client->fill([
            'pay_score' => $evaluation['score'],
            'on_time_pct' => $evaluation['on_time_pct'],
            'max_days_late' => $evaluation['max_days_late'],
            'overdue_installments' => $evaluation['installments']['overdue'],
        ]);
        if ($client->isDirty()) {
            $client->scored_at = now();
            $client->save();
        }
    }

    /** A quiénes recalcular cada noche: los que tienen un crédito activo y los que ya tienen puntaje. */
    public function idsToScore(): Collection
    {
        return $this->client->newQuery()
            ->where(fn ($query) => $query
                ->whereNotNull('pay_score')
                ->orWhereExists(fn ($loans) => $loans->selectRaw('1')->from('loans')->whereColumn('loans.client_id', 'clients.id')->where('loans.status', 'active')))
            ->pluck('id');
    }
}
