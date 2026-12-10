<?php

namespace App\Http\Modules\Sync\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Sync\Events\PositionUpdated;
use App\Http\Modules\Sync\Repositories\PositionRepository;
use App\Support\DeviceTime;
use App\Support\Result;

/**
 * Guarda el rastro GPS que subió el celular (en lote, sin repetir ids) y avisa por Reverb la última posición al panel
 * "En vivo" del negocio. Un punto con hora rara (futuro o muy viejo) queda con la hora del servidor.
 */
class RecordPositionsService extends BaseService
{
    public function __construct(private PositionRepository $positionRepository) {}

    public function execute(array $data): Result
    {
        try {
            $user = auth()->user();
            $routeId = app('active_route_id');
            $rows = collect($data['positions'])->map(fn (array $point) => [
                'id' => $point['id'],
                'user_id' => $user->id,
                'collection_route_id' => $routeId,
                'latitude' => (float) $point['latitude'],
                'longitude' => (float) $point['longitude'],
                'accuracy' => $point['accuracy'] ?? null,
                'speed' => $point['speed'] ?? null,
                'heading' => $point['heading'] ?? null,
                'battery' => $point['battery'] ?? null,
                'recorded_at' => DeviceTime::accept($point['recorded_at'] ?? null)->toDateTimeString(),
                'created_at' => now()->toDateTimeString(),
            ]);

            $saved = $this->positionRepository->saveMany($rows->all());
            $latest = $rows->sortBy('recorded_at')->last();
            if ($latest && tenant()) {
                // Si Reverb no responde, el rastro igual queda guardado.
                rescue(fn () => broadcast(new PositionUpdated((string) tenant('id'), [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'route_id' => $routeId,
                    'latitude' => $latest['latitude'],
                    'longitude' => $latest['longitude'],
                    'accuracy' => $latest['accuracy'],
                    'recorded_at' => $latest['recorded_at'],
                ])), report: true);
            }

            return Result::success(message: 'Posiciones guardadas.', data: ['saved' => $saved]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos guardar las posiciones.', message: $th->getMessage());
        }
    }
}
