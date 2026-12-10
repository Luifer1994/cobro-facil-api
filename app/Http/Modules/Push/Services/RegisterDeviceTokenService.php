<?php

namespace App\Http\Modules\Push\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Push\Repositories\DeviceTokenRepository;
use App\Support\Result;

/** La app avisa en qué celular está la sesión del negocio, para mandarle notificaciones ahí. */
class RegisterDeviceTokenService extends BaseService
{
    public function __construct(private DeviceTokenRepository $deviceTokenRepository) {}

    public function execute(array $data): Result
    {
        if (! tenancy()->initialized) {
            return Result::failure(error: 'Las notificaciones son de un negocio: entra a uno para recibirlas.', code: 422);
        }

        try {
            $this->deviceTokenRepository->register((string) auth()->id(), $data['token'], $data['platform'] ?? null);

            return Result::success(message: 'Este celular ya recibe notificaciones.');
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos activar las notificaciones en este celular.', message: $th->getMessage(), code: 500);
        }
    }
}
