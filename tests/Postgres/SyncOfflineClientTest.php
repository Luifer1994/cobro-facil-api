<?php

namespace Tests\Postgres;

use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Holidays\Models\Holiday;
use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Http\Modules\Sync\Models\SyncCommand;
use App\Http\Modules\Sync\Services\PullChangesService;
use App\Http\Modules\Sync\Services\PushCommandsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/** Un cliente registrado sin señal que ya existía, y qué clientes bajan al celular según los permisos. */
class SyncOfflineClientTest extends PostgresTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Los festivos salen de la base central, que aquí no se prueba.
        $this->mock(HolidayRepository::class)->shouldReceive('getByYear')
            ->andReturnUsing(fn (int $year) => new Collection([(new Holiday)->forceFill(['date' => "$year-01-01", 'year' => $year, 'name' => 'Año Nuevo'])]));
    }

    private function allow(string ...$names): void
    {
        foreach ($names as $name) {
            $this->user->givePermissionTo(Permission::findOrCreate($name, 'api'));
        }
    }

    private function command(string $type, string $entityId, array $payload, array $dependsOn = []): array
    {
        return ['id' => (string) Str::uuid7(), 'type' => $type, 'entity_id' => $entityId, 'recorded_at' => now()->toIso8601String(), 'offline' => true, 'depends_on' => $dependsOn, 'payload' => $payload];
    }

    private function push(array ...$commands): array
    {
        $result = app(PushCommandsService::class)->execute($commands);
        $this->assertTrue($result->isSuccess(), (string) $result->getMessage());

        return $result->getData()['results'];
    }

    private function pull(int $cursor = 0): array
    {
        $result = app(PullChangesService::class)->execute(['cursor' => $cursor]);
        $this->assertTrue($result->isSuccess(), (string) $result->getMessage());

        return $result->getData();
    }

    private function loanPayload(string $clientId): array
    {
        return ['client_id' => $clientId, 'amount' => 100_000, 'interest_rate' => 20, 'installments_count' => 10, 'frequency' => 'diario',
            'off_days' => [], 'skip_holidays' => false, 'rounding' => BusinessSetting::ROUNDINGS[0], 'charges' => [], 'disbursements' => [['payment_method_id' => $this->cash->id, 'amount' => 100_000]]];
    }

    public function test_el_credito_hecho_sin_senal_queda_en_la_ficha_que_ya_existia(): void
    {
        $this->allow('clients-create', 'loans-create');
        $this->openBox()->forceFill(['base_amount' => 1_000_000])->save();
        $office = Client::query()->create(['name' => 'Juan Carlos Pérez Gómez', 'document_number' => '1098765432', 'address' => 'Calle 1']);
        $phoneId = (string) Str::uuid7();
        $create = $this->command('client.create', $phoneId, ['document_number' => '1098765432', 'name' => 'juan perez', 'address' => 'Otra']);
        $loan = $this->command('loan.create', (string) Str::uuid7(), $this->loanPayload($phoneId), [$create['id']]);

        [$first, $second] = $this->push($create, $loan);

        $this->assertSame(SyncCommand::STATUS_APPLIED, $first['status'], (string) $first['message']);
        $this->assertSame($office->id, $first['data']['id']);
        $this->assertSame($office->id, $first['changes']['clients'][0]['id']);
        $this->assertSame(SyncCommand::STATUS_APPLIED, $second['status'], (string) $second['message']);
        $this->assertSame($office->id, Loan::query()->find($loan['entity_id'])->client_id);
        $this->assertSame('Calle 1', $office->fresh()->address);
        $this->assertSame(1, Client::query()->count());
        $this->assertSame(SyncCommand::STATUS_DUPLICATE, $this->push($create)[0]['status']);
    }

    public function test_con_otro_nombre_no_se_le_presta_a_quien_no_es(): void
    {
        $this->allow('clients-create');
        Client::query()->create(['name' => 'Marta Ruiz', 'document_number' => '1098765432']);

        [$result] = $this->push($this->command('client.create', (string) Str::uuid7(), ['document_number' => '1098765432', 'name' => 'Pedro Ruiz']));

        $this->assertSame(SyncCommand::STATUS_REJECTED, $result['status']);
        $this->assertStringContainsString('Marta Ruiz', $result['message']);
    }

    public function test_editar_el_registro_repetido_no_pisa_la_ficha(): void
    {
        $this->allow('clients-create', 'clients-update');
        $office = Client::query()->create(['name' => 'Juan Pérez', 'document_number' => '1098765432', 'address' => 'Calle 1']);
        $phoneId = (string) Str::uuid7();
        $create = $this->command('client.create', $phoneId, ['document_number' => '1098765432', 'name' => 'Juan Pérez']);
        $update = $this->command('client.update', $phoneId, ['document_number' => '1098765432', 'name' => 'Juan Pérez', 'address' => null], [$create['id']]);

        foreach ($this->push($create, $update) as $result) {
            $this->assertSame(SyncCommand::STATUS_APPLIED, $result['status'], (string) $result['message']);
        }
        $this->assertSame('Calle 1', $office->fresh()->address);
    }

    public function test_quien_ve_los_clientes_los_baja_todos_y_quien_cobra_solo_los_suyos(): void
    {
        $this->allow('payments-create');
        $mine = $this->client();
        $this->loanFor($mine);
        $other = $this->client();

        $pulled = $this->pull();
        $this->assertSame('route', $pulled['scope']);
        $this->assertSame([$mine->id], array_column($pulled['changes']['clients'], 'id'));

        $this->allow('clients-list');
        $pulled = $this->pull();
        $this->assertSame('route+clients', $pulled['scope']);
        $this->assertEqualsCanonicalizing([$mine->id, $other->id], array_column($pulled['changes']['clients'], 'id'));
    }

    public function test_quien_solo_ve_su_caja_no_baja_la_cartera(): void
    {
        $this->allow('cash-own');
        $this->loanFor($this->client());

        $pulled = $this->pull();
        $this->assertSame('own', $pulled['scope']);
        $this->assertSame([], $pulled['changes']['loans'] ?? []);
        $this->assertSame([], $pulled['changes']['clients'] ?? []);
    }
}
