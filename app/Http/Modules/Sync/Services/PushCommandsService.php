<?php

namespace App\Http\Modules\Sync\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Http\Modules\Sync\Models\SyncCommand;
use App\Http\Modules\Sync\Repositories\SyncChangeRepository;
use App\Http\Modules\Sync\Repositories\SyncCommandRepository;
use App\Http\Modules\Sync\Support\CommandHandlers;
use App\Http\Modules\Sync\Support\CommandValidator;
use App\Http\Modules\Sync\Support\SyncSerializer;
use App\Support\AuditTrail;
use App\Support\BusinessDate;
use App\Support\Money;
use App\Support\Result;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

/**
 * Aplica en orden los comandos que subió el celular. Cada uno pasa por el service de siempre (vía su handler).
 *
 * Respuesta por comando: applied · duplicate (ya se había aplicado: no se repite) · rejected (el servidor no lo acepta:
 * validación, 404, 409, 422 o sin permiso; va a "Para revisar" y "Reintentar" lo vuelve a evaluar) · retry (error inesperado: no se guarda y el celular lo
 * reintenta). Si uno queda en retry, los que dependen de él también. `changes` lleva la versión del servidor de lo que
 * tocó, con la misma forma del pull.
 */
class PushCommandsService extends BaseService
{
    private const REJECTED_CODES = [403, 404, 409, 422];

    /** Un comando que llega más de esto después de hecho se hizo sin señal (en la bitácora va como "sin señal"). */
    private const OFFLINE_AFTER_SECONDS = 120;

    public function __construct(
        private SyncCommandRepository $commandRepository,
        private SyncChangeRepository $changeRepository,
        private BusinessSettingRepository $businessSettingRepository,
    ) {}

    /** @param  array<string, array<string, UploadedFile>>  $files */
    public function execute(array $commands, array $files = []): Result
    {
        try {
            $serializer = new SyncSerializer($this->businessSettingRepository->current()->overdue_after);
            $retrying = [];
            $results = [];
            $offline = [];

            foreach ($commands as $command) {
                $command = CommandHandlers::for($command['type'])?->prepare($command) ?? $command;
                $wasOffline = $this->madeOffline($command);
                $result = AuditTrail::via($wasOffline ? 'sync' : 'app', fn () => $this->apply($command, $files[$command['id']] ?? [], $retrying));
                if ($result['status'] === SyncCommand::STATUS_RETRY) {
                    $retrying[] = $command['id'];
                }
                if ($wasOffline && $result['status'] === SyncCommand::STATUS_APPLIED) {
                    $offline[] = $command;
                }
                $results[] = $this->withChanges($result, $command, $serializer);
            }
            $this->auditOffline($offline);

            return Result::success(message: 'Comandos procesados.', data: ['results' => $results]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos procesar lo que subió el celular.', message: $th->getMessage());
        }
    }

    private function apply(array $command, array $files, array $retrying): array
    {
        $base = ['id' => $command['id']];

        $stored = $this->commandRepository->getById($command['id']);
        if ($stored?->status === SyncCommand::STATUS_APPLIED) {
            return $this->duplicate($stored);
        }

        if (array_intersect($command['depends_on'] ?? [], $retrying)) {
            return [...$base, 'status' => SyncCommand::STATUS_RETRY, 'code' => null, 'message' => 'Espera a que suba lo anterior.', 'data' => null];
        }

        $handler = CommandHandlers::for($command['type']);
        if (! $handler) {
            return $this->remember($command, SyncCommand::STATUS_REJECTED, 422, 'Esta versión del servidor no entiende ese registro.');
        }
        if (! auth()->user()->hasAnyPermission(explode('|', $handler->permission()))) {
            return $this->remember($command, SyncCommand::STATUS_REJECTED, 403, 'No tienes permiso para esto.');
        }

        $settled = $handler->settled($command);
        if ($settled) {
            // `notice`: el celular se lo cuenta al cobrador (quedó distinto a como lo guardó).
            return $settled->isSuccess()
                ? [...$this->remember($command, SyncCommand::STATUS_APPLIED, $settled->getCode(), $settled->getMessage(), $settled->getData()), 'notice' => $settled->getMessage()]
                : $this->remember($command, SyncCommand::STATUS_REJECTED, $settled->getCode(), $settled->getError());
        }

        $input = [...($command['payload'] ?? []), 'id' => $command['entity_id']];
        foreach ($handler->files() as $field) {
            if (($files[$field] ?? null) instanceof UploadedFile) {
                $input[$field] = $files[$field];
            }
        }

        [$data, $error] = CommandValidator::validate($handler, $command, $input);
        if ($error !== null) {
            return $this->remember($command, SyncCommand::STATUS_REJECTED, 422, $error);
        }

        $result = $handler->run([...$data, 'id' => $command['entity_id'], 'recorded_at' => $command['recorded_at'] ?? null], $command);
        if ($result->isSuccess()) {
            return $this->remember($command, SyncCommand::STATUS_APPLIED, $result->getCode(), $result->getMessage(), $result->getData());
        }
        if (in_array($result->getCode(), self::REJECTED_CODES, true)) {
            return $this->remember($command, SyncCommand::STATUS_REJECTED, $result->getCode(), $result->getError());
        }

        report(new \RuntimeException("sync {$command['type']} {$command['id']}: {$result->getError()} {$result->getMessage()}"));

        return [...$base, 'status' => SyncCommand::STATUS_RETRY, 'code' => $result->getCode(), 'message' => $result->getError(), 'data' => null];
    }

    /** Sin señal: lo dice el celular (`offline`); un celular viejo que no lo manda, si llegó mucho después de hecho. */
    private function madeOffline(array $command): bool
    {
        if (array_key_exists('offline', $command) && $command['offline'] !== null) {
            return (bool) $command['offline'];
        }
        $recordedAt = $command['recorded_at'] ?? null;

        return $recordedAt && CarbonImmutable::parse($recordedAt)->diffInSeconds(now(), false) > self::OFFLINE_AFTER_SECONDS;
    }

    /** Bitácora: "sincronizó 6 movimientos hechos sin señal · 4 pagos, 1 gasto, 1 no pagó · cobró $ … · hechos entre…". */
    private function auditOffline(array $commands): void
    {
        if (! $commands) {
            return;
        }
        $counts = collect($commands)->countBy('type')->map(function ($count, $type) {
            [$one, $many] = CommandHandlers::LABELS[$type] ?? [$type, $type];

            return $count.' '.($count === 1 ? $one : $many);
        })->values()->all();
        $times = collect($commands)->pluck('recorded_at')->filter()->map(fn ($at) => CarbonImmutable::parse($at)->setTimezone(BusinessDate::timezone()))->sort()->values();
        $format = fn (CarbonImmutable $at) => $at->format('j/m g:i').' '.($at->format('a') === 'am' ? 'a. m.' : 'p. m.');
        $range = $times->isEmpty() ? null : ($times->count() === 1 ? 'hecho el '.$format($times->first()) : 'hechos entre el '.$format($times->first()).' y el '.$format($times->last()));
        $total = count($commands);
        $collected = collect($commands)->where('type', 'payment.create')->sum(fn ($command) => (int) ($command['payload']['amount'] ?? 0));

        AuditTrail::via('sync', fn () => AuditTrail::record([
            'category' => 'sync',
            'action' => 'sync.offline_pushed',
            'summary' => "sincronizó {$total} ".($total === 1 ? 'movimiento hecho' : 'movimientos hechos').' sin señal',
            'detail' => implode(' · ', array_filter([implode(', ', $counts), $collected ? 'cobró '.Money::format($collected) : null, $range])),
            'route_id' => app()->bound('active_route_id') ? app('active_route_id') : null,
        ]));
    }

    /** Ya se había aplicado: responde lo mismo de esa vez. */
    private function duplicate(SyncCommand $stored): array
    {
        return ['id' => $stored->id, 'status' => SyncCommand::STATUS_DUPLICATE, 'code' => $stored->code,
            'message' => $stored->response['message'] ?? null, 'data' => $stored->response['data'] ?? null];
    }

    private function remember(array $command, string $status, ?int $code, ?string $message, mixed $data = null): array
    {
        $stored = $this->commandRepository->remember([
            'id' => $command['id'],
            'user_id' => auth()->id(),
            'type' => $command['type'],
            'entity_id' => $command['entity_id'] ?? null,
            'status' => $status,
            'code' => $code,
            'response' => ['message' => $message, 'data' => is_array($data) ? $data : null],
            'received_at' => now(),
        ]);
        if ($stored->status !== $status) {
            return $this->duplicate($stored);
        }

        return ['id' => $command['id'], 'status' => $status, 'code' => $code, 'message' => $message, 'data' => $data];
    }

    private function withChanges(array $result, array $command, SyncSerializer $serializer): array
    {
        $handler = CommandHandlers::for($command['type']);
        if (! $handler || $result['status'] === SyncCommand::STATUS_RETRY) {
            return $result;
        }

        return [...$result, 'changes' => $serializer->tables(array_filter($handler->changes($command, $this->changeRepository), fn ($rows) => $rows->isNotEmpty()))];
    }
}
