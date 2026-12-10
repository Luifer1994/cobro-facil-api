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
use App\Support\Result;
use Illuminate\Http\UploadedFile;

/**
 * Aplica en orden los comandos que subió el celular. Cada uno pasa por el service de siempre (vía su handler).
 *
 * Respuesta por comando: applied · duplicate (ya había llegado: no se repite) · rejected (el servidor no lo acepta:
 * validación, 404, 409, 422 o sin permiso; va a "Para revisar") · retry (error inesperado: no se guarda y el celular lo
 * reintenta). Si uno queda en retry, los que dependen de él también. `changes` lleva la versión del servidor de lo que
 * tocó, con la misma forma del pull.
 */
class PushCommandsService extends BaseService
{
    private const REJECTED_CODES = [403, 404, 409, 422];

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

            foreach ($commands as $command) {
                $result = $this->apply($command, $files[$command['id']] ?? [], $retrying);
                if ($result['status'] === SyncCommand::STATUS_RETRY) {
                    $retrying[] = $command['id'];
                }
                $results[] = $this->withChanges($result, $command, $serializer);
            }

            return Result::success(message: 'Comandos procesados.', data: ['results' => $results]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos procesar lo que subió el celular.', message: $th->getMessage());
        }
    }

    private function apply(array $command, array $files, array $retrying): array
    {
        $base = ['id' => $command['id']];

        $stored = $this->commandRepository->getById($command['id']);
        if ($stored) {
            return [...$base, 'status' => $stored->status === SyncCommand::STATUS_REJECTED ? SyncCommand::STATUS_REJECTED : SyncCommand::STATUS_DUPLICATE,
                'code' => $stored->code, 'message' => $stored->response['message'] ?? null, 'data' => $stored->response['data'] ?? null];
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

    private function remember(array $command, string $status, ?int $code, ?string $message, mixed $data = null): array
    {
        $this->commandRepository->remember([
            'id' => $command['id'],
            'user_id' => auth()->id(),
            'type' => $command['type'],
            'entity_id' => $command['entity_id'] ?? null,
            'status' => $status,
            'code' => $code,
            'response' => ['message' => $message, 'data' => is_array($data) ? $data : null],
            'received_at' => now(),
        ]);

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
