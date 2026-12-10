<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Support\Result;

/**
 * Marca la casa del cliente con la ubicación del celular (el cobrador está en la puerta). Solo si aún no tiene pin:
 * cambiar uno que ya existe es editar el cliente (`clients-update`). Con el GPS impreciso no se guarda.
 */
class SaveLocationClientService extends BaseService
{
    public const MAX_ACCURACY = 100;

    public function __construct(private ClientRepository $clientRepository) {}

    public function execute(string $id, array $data): Result
    {
        try {
            $client = $this->clientRepository->getById($id);
            if (! $client) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }
            if ($client->latitude !== null) {
                return Result::failure(error: "{$client->name} ya tiene la casa marcada. Para moverla, edita el cliente.", code: 422);
            }

            $accuracy = isset($data['location_accuracy']) ? (int) round($data['location_accuracy']) : null;
            if ($accuracy !== null && $accuracy > self::MAX_ACCURACY) {
                return Result::failure(error: "El GPS está impreciso (± {$accuracy} m). Espera unos segundos al aire libre e intenta de nuevo.", code: 422);
            }

            $location = ['latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude'], 'location_accuracy' => $accuracy];
            if (! $this->clientRepository->saveLocationIfMissing($client->id, $location)) {
                return Result::failure(error: "{$client->name} ya tiene la casa marcada. Para moverla, edita el cliente.", code: 422);
            }

            return Result::success(message: "Casa de {$client->name} guardada: la próxima vez sale en el mapa.", data: $location);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos guardar la ubicación.', message: $th->getMessage());
        }
    }
}
