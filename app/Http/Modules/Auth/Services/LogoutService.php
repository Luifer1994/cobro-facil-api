<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Support\Result;

class LogoutService extends BaseService
{
    public function execute(): Result
    {
        try {
            auth()->logout();

            return Result::success(message: 'Sesión cerrada correctamente');
        } catch (\Throwable $th) {
            return Result::failure(error: 'Error al intentar cerrar sesión', message: $th->getMessage());
        }
    }
}
