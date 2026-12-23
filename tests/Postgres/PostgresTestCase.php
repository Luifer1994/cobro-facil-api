<?php

namespace Tests\Postgres;

use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use App\Http\Modules\Users\Models\User;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pruebas contra Postgres de verdad (secuencias, bloqueos, `distinct on`), con el esquema de un negocio. Necesitan una base
 * aparte en PG_TEST_DATABASE, que tiene que terminar en `_test` porque se borra y se vuelve a crear; sin ella se saltan.
 */
abstract class PostgresTestCase extends TestCase
{
    private static bool $migrated = false;

    protected User $user;

    protected CollectionRoute $route;

    protected PaymentMethod $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) getenv('PG_TEST_DATABASE');
        if ($database === '') {
            $this->markTestSkipped('Sin PG_TEST_DATABASE: no se prueba contra Postgres.');
        }
        if (! str_ends_with($database, '_test')) {
            $this->fail('PG_TEST_DATABASE tiene que terminar en _test: esa base se borra.');
        }
        config(['database.connections.pg_test' => [...config('database.connections.pgsql'), 'url' => null, 'database' => $database], 'database.default' => 'pg_test']);
        DB::purge('pg_test');

        if (! self::$migrated) {
            Artisan::call('migrate:fresh', ['--database' => 'pg_test', '--path' => 'database/migrations/tenant', '--force' => true]);
            self::$migrated = true;
        }
        DB::beginTransaction();
        $this->seedBusiness();
    }

    protected function tearDown(): void
    {
        if (config('database.default') === 'pg_test') {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            DB::disconnect('pg_test');
        }
        parent::tearDown();
    }

    private function seedBusiness(): void
    {
        $this->user = User::query()->forceCreate(['id' => (string) Str::uuid7(), 'name' => 'Ana', 'email' => 'ana@prueba.test', 'password' => 'x', 'is_active' => true]);
        $this->route = CollectionRoute::query()->create(['name' => 'Centro', 'color' => '#0B6E4F', 'is_active' => true]);
        $this->route->users()->attach($this->user->id);
        $this->cash = PaymentMethod::query()->where('is_system', true)->first()
            ?? PaymentMethod::query()->forceCreate(['id' => (string) Str::uuid7(), 'name' => 'Efectivo', 'is_system' => true, 'is_active' => true]);
        auth('api')->setUser($this->user);
        auth()->shouldUse('api');
        app()->instance('active_route_id', $this->route->id);
    }

    protected function openBox(): CashSession
    {
        return CashSession::query()->create(['id' => (string) Str::uuid7(), 'user_id' => $this->user->id, 'status' => CashSession::STATUS_OPEN, 'base_amount' => 0, 'opened_at' => now()->subHour(), 'opened_by' => $this->user->id]);
    }

    protected function client(): Client
    {
        return Client::query()->create(['name' => 'Cliente', 'document_number' => (string) random_int(10_000_000, 99_999_999)]);
    }

    /** Un crédito de 100.000 en 4 cuotas de 25.000. */
    protected function loanFor(Client $client, array $attributes = [], ?Loan $renewed = null): Loan
    {
        $today = CarbonImmutable::parse(BusinessDate::today());

        return app(LoanRepository::class)->createWithInstallments([
            'client_id' => $client->id,
            'collection_route_id' => $this->route->id,
            'status' => Loan::STATUS_ACTIVE,
            'amount' => 100_000,
            'interest_rate' => 0,
            'total' => 100_000,
            'installment_amount' => 25_000,
            'installments_count' => 4,
            'frequency' => 'diario',
            'off_days' => [],
            'skip_holidays' => false,
            'rounding' => 0,
            'start_date' => $today->toDateString(),
            'end_date' => $today->addDays(4)->toDateString(),
            'renewal_balance' => 0,
            'charges_total' => 0,
            'delivered_amount' => 100_000,
            'created_by' => $this->user->id,
            ...$attributes,
        ], [
            'installments' => array_map(fn (int $number) => ['number' => $number, 'due_date' => $today->addDays($number)->toDateString(), 'amount' => 25_000], range(1, 4)),
            'disbursements' => [['payment_method_id' => $this->cash->id, 'amount' => 100_000]],
        ], $renewed);
    }
}
