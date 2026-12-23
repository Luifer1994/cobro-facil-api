<?php

namespace Tests\Postgres;

use App\Http\Modules\Payments\Models\Payment;
use App\Http\Modules\Sync\Models\SyncCommand;
use App\Http\Modules\Sync\Repositories\SyncCommandRepository;
use App\Http\Modules\Sync\Services\PushCommandsService;
use App\Http\Modules\Sync\Support\CommandHandlers;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/** La bandeja del celular: nada se aplica dos veces y "Reintentar" sirve cuando ya se arregló lo que faltaba. */
class SyncPushTest extends PostgresTestCase
{
    private function command(string $loanId): array
    {
        return [
            'id' => (string) Str::uuid7(),
            'type' => 'payment.create',
            'entity_id' => (string) Str::uuid7(),
            'recorded_at' => now()->toIso8601String(),
            'offline' => true,
            'depends_on' => [],
            'payload' => ['loan_id' => $loanId, 'payment_method_id' => $this->cash->id, 'amount' => 25_000],
        ];
    }

    private function push(array $command): array
    {
        $result = app(PushCommandsService::class)->execute([$command]);
        $this->assertTrue($result->isSuccess(), (string) $result->getMessage());

        return $result->getData()['results'][0];
    }

    protected function setUp(): void
    {
        parent::setUp();
        foreach (explode('|', CommandHandlers::for('payment.create')->permission()) as $name) {
            $this->user->givePermissionTo(Permission::findOrCreate($name, 'api'));
        }
    }

    public function test_reintentar_un_rechazado_lo_vuelve_a_evaluar(): void
    {
        $command = $this->command($this->loanFor($this->client())->id);

        $rejected = $this->push($command);
        $this->assertSame(SyncCommand::STATUS_REJECTED, $rejected['status']);
        $this->assertSame(422, $rejected['code']);

        $this->openBox();
        $this->assertSame(SyncCommand::STATUS_APPLIED, $this->push($command)['status']);
        $this->assertSame(SyncCommand::STATUS_DUPLICATE, $this->push($command)['status']);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_lo_aplicado_nunca_baja_a_rechazado(): void
    {
        $this->openBox();
        $command = $this->command($this->loanFor($this->client())->id);
        $this->push($command);

        $stored = app(SyncCommandRepository::class)->remember(['id' => $command['id'], 'user_id' => $this->user->id, 'type' => $command['type'], 'status' => SyncCommand::STATUS_REJECTED, 'code' => 409, 'received_at' => now()]);

        $this->assertSame(SyncCommand::STATUS_APPLIED, $stored->status);
        $this->assertSame(SyncCommand::STATUS_APPLIED, SyncCommand::query()->find($command['id'])->status);
    }
}
