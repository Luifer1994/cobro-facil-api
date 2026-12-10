<?php

namespace App\Http\Modules\Push\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Push\Repositories\DeviceTokenRepository;
use App\Support\Result;

/** Al cerrar sesión, el celular deja de recibir las notificaciones de esa cuenta. */
class RemoveDeviceTokenService extends BaseService
{
    public function __construct(private DeviceTokenRepository $deviceTokenRepository) {}

    public function execute(array $data): Result
    {
        if (! tenancy()->initialized) {
            return Result::success(message: 'Este celular no recibía notificaciones.');
        }

        try {
            $this->deviceTokenRepository->removeFor((string) auth()->id(), $data['token']);

            return Result::success(message: 'Este celular ya no recibe notificaciones.');
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos apagar las notificaciones de este celular.', message: $th->getMessage(), code: 500);
        }
    }
}
