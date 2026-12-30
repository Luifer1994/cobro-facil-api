<?php

namespace Database\Seeders;

use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Clients\Services\ScoreClientService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Services\BuildLoanScheduleService;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Http\Modules\Payments\Models\Payment;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Observers\ClientScoreObserver;
use App\Support\AuditTrail;
use App\Support\BusinessDate;
use App\Support\PaymentAllocator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos de prueba para ver el cobro con volumen: clientes con cédula 1099xxxxxx y créditos en una ruta, con historia
 * de pagos día por día. Casos: al día, atrasado, en mora, abonos, ya cobrado hoy, "no pagó" hoy, semanales,
 * recién entregados, por aprobar y pagados. Se corre con `php artisan tenants:demo {negocio}`.
 */
class DemoCollectionSeeder extends Seeder
{
    public const DOCUMENT_PREFIX = '1099';

    private const CENTER = [9.7914, -74.7836];

    private const FIRST = ['María', 'José', 'Luis', 'Ana', 'Carlos', 'Luz', 'Jorge', 'Marta', 'Andrés', 'Diana', 'Pedro', 'Yolanda', 'Juan', 'Sandra', 'Óscar', 'Claudia', 'Wilmer', 'Patricia', 'Édgar', 'Rosa', 'Fabián', 'Gloria', 'Hernán', 'Liliana', 'Jairo', 'Nubia', 'Alexis', 'Dayana', 'Rafael', 'Yésica', 'Néstor', 'Paola', 'Julián', 'Adriana', 'Germán', 'Leidy', 'Ramiro', 'Ángela', 'Camilo', 'Milena'];

    private const LAST = ['Pérez', 'Gómez', 'Rodríguez', 'Martínez', 'López', 'Hernández', 'García', 'Díaz', 'Torres', 'Ramírez', 'Castro', 'Vargas', 'Rojas', 'Morales', 'Ortiz', 'Jiménez', 'Ruiz', 'Álvarez', 'Mendoza', 'Suárez', 'Cárdenas', 'Mercado', 'Petro', 'Arrieta', 'Banda', 'Doria', 'Polo', 'Sierra', 'Lozano', 'Montes', 'Padilla', 'Contreras'];

    private const HOODS = ['Centro', 'El Carmen', 'San Rafael', 'Las Flores', 'Villa Ligia', 'El Prado', 'La Esperanza', 'Altos del Río', 'Pueblo Nuevo', 'San José', 'Brisas del Magdalena', 'Los Almendros', 'El Bosque', '20 de Julio', 'Kennedy'];

    private const JOBS = ['Tienda', 'Venta de minutos', 'Mototaxi', 'Peluquería', 'Venta de frutas', 'Modista', 'Ferretería', 'Comidas rápidas', 'Taller de motos', 'Venta de ropa', 'Panadería', 'Miscelánea', 'Fritos', 'Lavandería', 'Droguería'];

    /** Reparto de los casos (suma 100). */
    private const CASES = [
        'al_dia' => 30, 'cobrado_hoy' => 14, 'abona' => 8, 'atrasado' => 14, 'mora' => 8, 'no_pago_hoy' => 6,
        'semanal' => 8, 'nuevo' => 4, 'pendiente' => 3, 'pagado' => 5,
    ];

    public int $clients = 180;

    public string $routeId;

    /** @var string[] */
    public array $collectors = [];

    /** @var array<int, string> */
    private array $methods = [];

    private BusinessSetting $settings;

    private string $today;

    private array $counts = [];

    public function __construct(
        private BuildLoanScheduleService $buildLoanScheduleService,
        private PaymentRepository $paymentRepository,
    ) {}

    public function run(): array
    {
        $this->settings = BusinessSetting::query()->firstOrFail();
        $this->today = BusinessDate::today();
        $this->methods = DB::table('payment_methods')->where('is_active', true)->orderByDesc('is_system')->pluck('id')->all();

        $used = Client::query()->pluck('document_number')->flip()->all();
        // Sin recalcular el puntaje en cada pago: se calcula una vez al final, para todos.
        // Sin bitácora para los datos de prueba (miles de pagos): no son movimientos reales.
        AuditTrail::muted(fn () => ClientScoreObserver::paused(function () use (&$used) {
            for ($i = 0; $i < $this->clients; $i++) {
                $client = $this->client($used);
                $case = $this->pickCase();
                $this->counts[$case] = ($this->counts[$case] ?? 0) + 1;
                $this->{'case'.Str::studly($case)}($client);
            }
        }));
        app(ScoreClientService::class)->execute();

        return $this->counts;
    }

    /**
     * Borra lo que creó este seeder (clientes 1099…, sus créditos, pagos y visitas). Pagos, visitas, créditos y
     * clientes se borran por el modelo para que el celular sin conexión se entere (`sync_deletions`).
     */
    public static function wipe(): int
    {
        $clientIds = Client::query()->where('document_number', 'like', self::DOCUMENT_PREFIX.'%')->pluck('id');
        DB::transaction(function () use ($clientIds) {
            $loanIds = Loan::query()->whereIn('client_id', $clientIds)->pluck('id');
            DB::table('payment_allocations')->whereIn('payment_id', Payment::query()->whereIn('loan_id', $loanIds)->select('id'))->delete();
            Payment::query()->whereIn('loan_id', $loanIds)->lazyById()->each->delete();
            CollectionVisit::query()->whereIn('loan_id', $loanIds)->lazyById()->each->delete();
            foreach (['loan_installments', 'loan_charges', 'loan_disbursements'] as $table) {
                DB::table($table)->whereIn('loan_id', $loanIds)->delete();
            }
            Loan::query()->whereIn('id', $loanIds)->lazyById()->each->delete();
            Client::query()->whereIn('id', $clientIds)->lazyById()->each->delete();
        });

        return $clientIds->count();
    }

    private function caseAlDia(Client $client): void
    {
        $loan = $this->loan($client, $this->daysAgo(4, 18));
        $this->history($loan, fn () => 'full');
    }

    private function caseCobradoHoy(Client $client): void
    {
        $loan = $this->loan($client, $this->daysAgo(3, 18));
        $this->history($loan, fn () => 'full');
        $due = $this->owedToday($loan);
        if ($due > 0) {
            $extra = mt_rand(1, 10) <= 2 ? $loan->installment_amount : 0;
            $this->pay($loan, min($due + $extra, $this->balance($loan)), $this->today);
        }
    }

    private function caseAbona(Client $client): void
    {
        $loan = $this->loan($client, $this->daysAgo(5, 18));
        $this->history($loan, fn () => ['full', 'full', 'half', 'none'][mt_rand(0, 3)]);
    }

    private function caseAtrasado(Client $client): void
    {
        $loan = $this->loan($client, $this->daysAgo(6, 18));
        $missed = mt_rand(1, 2);
        $dates = $this->pastDueDates($loan);
        $this->history($loan, fn ($date) => in_array($date, array_slice($dates, -$missed), true) ? 'none' : 'full');
    }

    private function caseMora(Client $client): void
    {
        $loan = $this->loan($client, $this->daysAgo(12, 24));
        $stopAfter = mt_rand(2, 6);
        $this->history($loan, fn ($date, $index) => $index < $stopAfter ? 'full' : (mt_rand(1, 10) === 1 ? 'half' : 'none'));
    }

    private function caseNoPagoHoy(Client $client): void
    {
        $loan = $this->loan($client, $this->daysAgo(3, 15));
        $this->history($loan, fn () => 'full');
        CollectionVisit::query()->create([
            'id' => (string) Str::uuid7(),
            'loan_id' => $loan->id,
            'client_id' => $client->id,
            'collection_route_id' => $this->routeId,
            'reason' => array_keys(CollectionVisit::REASONS)[mt_rand(0, count(CollectionVisit::REASONS) - 1)],
            'note' => mt_rand(0, 1) ? 'Dice que mañana sin falta.' : null,
            'latitude' => $client->latitude,
            'longitude' => $client->longitude,
            'distance_meters' => mt_rand(5, 60),
            'visited_by' => $this->collector(),
            'recorded_at' => $this->momentOn($this->today),
        ]);
    }

    private function caseSemanal(Client $client): void
    {
        $weeks = mt_rand(1, 5);
        $start = CarbonImmutable::parse($this->today)->subWeeks($weeks)->toDateString();
        $loan = $this->loan($client, $start, ['frequency' => 'semanal', 'installments_count' => mt_rand(6, 10), 'amount' => $this->amount(300000, 1500000)]);
        $this->history($loan, fn () => mt_rand(1, 10) <= 8 ? 'full' : 'none');
    }

    private function caseNuevo(Client $client): void
    {
        $this->loan($client, CarbonImmutable::parse($this->today)->subDays(mt_rand(0, 1))->toDateString());
    }

    private function casePendiente(Client $client): void
    {
        $this->loan($client, $this->today, ['amount' => $this->amount(1000000, 2000000)], Loan::STATUS_PENDING);
    }

    private function casePagado(Client $client): void
    {
        $loan = $this->loan($client, $this->daysAgo(35, 60), ['installments_count' => 20]);
        $this->history($loan, fn () => 'full');
        $left = $this->balance($loan);
        if ($left > 0) {
            $this->pay($loan, $left, CarbonImmutable::parse($this->today)->subDays(mt_rand(1, 5))->toDateString());
        }
    }

    /** Recorre las cuotas vencidas antes de hoy y paga según `$behavior($fecha, $índice)`: full | half | none. */
    private function history(Loan $loan, callable $behavior): void
    {
        foreach ($this->pastDueDates($loan) as $index => $date) {
            $kind = $behavior($date, $index);
            if ($kind === 'none') {
                continue;
            }
            $amount = $kind === 'half' ? intdiv($loan->installment_amount, 2) : $loan->installment_amount;
            if ($kind === 'full' && mt_rand(1, 20) === 1) {
                $amount = $loan->installment_amount * 2;
            }
            $amount = min($amount, $this->balance($loan));
            if ($amount <= 0) {
                break;
            }
            $this->pay($loan, $amount, $date);
        }
    }

    private function pay(Loan $loan, int $amount, string $date): void
    {
        $loan->load('installments');
        $allocations = collect(PaymentAllocator::allocate($loan->installments, $amount, $date, $this->settings->overpayment_mode))
            ->mapWithKeys(fn ($row) => [$row['number'] => $row['amount']])
            ->all();
        $client = $loan->client;
        $far = mt_rand(1, 12) === 1;
        $offset = $far ? 0.006 : 0.0002;

        $this->paymentRepository->record($loan, [
            'id' => (string) Str::uuid7(),
            'loan_id' => $loan->id,
            'client_id' => $loan->client_id,
            'collection_route_id' => $this->routeId,
            'payment_method_id' => mt_rand(1, 10) <= 7 ? $this->methods[0] : $this->methods[array_rand($this->methods)],
            'amount' => $amount,
            'status' => Payment::STATUS_VALID,
            'latitude' => $client->latitude + $offset,
            'longitude' => $client->longitude - $offset,
            'location_accuracy' => mt_rand(5, 30),
            'distance_meters' => PaymentAllocator::distance($client->latitude + $offset, $client->longitude - $offset, $client->latitude, $client->longitude),
            'collected_by' => $this->collector(),
            'recorded_at' => $this->momentOn($date),
        ], $allocations);
        $loan->refresh();
    }

    private function loan(Client $client, string $start, array $terms = [], string $status = Loan::STATUS_ACTIVE): Loan
    {
        $terms = array_merge([
            'amount' => $this->amount(200000, 1000000),
            'interest_rate' => (float) $this->settings->default_interest,
            'installments_count' => [20, 24, 24, 30][mt_rand(0, 3)],
            'frequency' => 'diario',
            'off_days' => $this->settings->off_days ?? [0],
            'skip_holidays' => (bool) $this->settings->skip_holidays,
            'rounding' => (int) $this->settings->rounding,
            'start_date' => $start,
        ], $terms);
        $built = $this->buildLoanScheduleService->execute($terms);
        if (! $built->isSuccess()) {
            throw new \RuntimeException($built->getError());
        }
        $schedule = $built->getData();

        $loan = Loan::query()->create([
            'client_id' => $client->id,
            'collection_route_id' => $this->routeId,
            'status' => $status,
            'amount' => $schedule['amount'],
            'interest_rate' => $schedule['interest_rate'],
            'total' => $schedule['total'],
            'installment_amount' => $schedule['installment_amount'],
            'installments_count' => count($schedule['installments']),
            'frequency' => $schedule['frequency'],
            'off_days' => array_values(array_map('intval', $terms['off_days'])),
            'skip_holidays' => $terms['skip_holidays'],
            'rounding' => $terms['rounding'],
            'start_date' => $schedule['start_date'],
            'end_date' => $schedule['end_date'],
            'charges_total' => 0,
            'renewal_balance' => 0,
            'delivered_amount' => $schedule['amount'],
            'created_by' => $this->collector(),
            'reviewed_by' => null,
        ]);
        $loan->installments()->createMany($schedule['installments']);
        $loan->disbursements()->create(['payment_method_id' => $this->methods[0], 'amount' => $schedule['amount']]);
        DB::table('loans')->where('id', $loan->id)->update(['created_at' => $this->momentOn($start)]);

        return $loan->refresh();
    }

    private function client(array &$used): Client
    {
        do {
            $document = self::DOCUMENT_PREFIX.str_pad((string) mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (isset($used[$document]));
        $used[$document] = true;

        $first = self::FIRST[array_rand(self::FIRST)];
        $name = $first.(mt_rand(0, 2) ? '' : ' '.self::FIRST[array_rand(self::FIRST)]).' '.self::LAST[array_rand(self::LAST)].' '.self::LAST[array_rand(self::LAST)];
        $withPin = mt_rand(1, 10) <= 9;

        return Client::query()->create([
            'document_number' => $document,
            'name' => $name,
            'phone' => '3'.mt_rand(0, 2).mt_rand(0, 9).str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT),
            'occupation' => self::JOBS[array_rand(self::JOBS)],
            'address' => 'Calle '.mt_rand(1, 80).' # '.mt_rand(1, 40).'-'.mt_rand(1, 99),
            'neighborhood' => self::HOODS[array_rand(self::HOODS)],
            'reference_name' => self::FIRST[array_rand(self::FIRST)].' '.self::LAST[array_rand(self::LAST)],
            'reference_phone' => '3'.mt_rand(0, 2).mt_rand(0, 9).str_pad((string) mt_rand(0, 9999999), 7, '0', STR_PAD_LEFT),
            'latitude' => $withPin ? self::CENTER[0] + mt_rand(-200, 200) / 10000 : null,
            'longitude' => $withPin ? self::CENTER[1] + mt_rand(-200, 200) / 10000 : null,
            'location_accuracy' => $withPin ? mt_rand(5, 25) : null,
            'is_blocked' => false,
            'created_by' => $this->collector(),
        ]);
    }

    private function pastDueDates(Loan $loan): array
    {
        return $loan->installments->filter(fn ($row) => $row->due_date->toDateString() < $this->today)
            ->map(fn ($row) => $row->due_date->toDateString())->values()->all();
    }

    private function owedToday(Loan $loan): int
    {
        return $loan->installments->filter(fn ($row) => $row->due_date->toDateString() <= $this->today)
            ->sum(fn ($row) => max(0, $row->amount - $row->paid));
    }

    private function balance(Loan $loan): int
    {
        return (int) $loan->installments()->sum(DB::raw('amount - paid'));
    }

    private function pickCase(): string
    {
        $roll = mt_rand(1, 100);
        foreach (self::CASES as $case => $weight) {
            if (($roll -= $weight) <= 0) {
                return $case;
            }
        }

        return 'al_dia';
    }

    private function daysAgo(int $min, int $max): string
    {
        return CarbonImmutable::parse($this->today)->subDays(mt_rand($min, $max))->toDateString();
    }

    private function amount(int $min, int $max): int
    {
        return intdiv(mt_rand($min, $max), 50000) * 50000;
    }

    private function collector(): ?string
    {
        return $this->collectors ? $this->collectors[array_rand($this->collectors)] : null;
    }

    /** Una hora de la jornada (7:00 a 17:30 en Bogotá) en UTC; hoy, nunca después de ahora. */
    private function momentOn(string $date): string
    {
        $start = CarbonImmutable::parse($date.' 07:00', BusinessDate::timezone());
        $end = CarbonImmutable::parse($date.' 17:30', BusinessDate::timezone());
        if ($date === $this->today) {
            $end = CarbonImmutable::now(BusinessDate::timezone())->subMinutes(5);
            if ($end <= $start) {
                $start = $end->subHour();
            }
        }

        return $start->addSeconds(mt_rand(0, max(1, $end->getTimestamp() - $start->getTimestamp())))->utc()->toDateTimeString();
    }
}
