<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Support\Result;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

/** Firma la suscripción de Laravel Echo a un canal privado (`routes/channels.php`) con la sesión JWT y el negocio del header. */
class AuthorizeChannelService extends BaseService
{
    public function execute(Request $request): Result
    {
        try {
            return Result::success(message: 'Canal autorizado', data: Broadcast::auth($request));
        } catch (\Throwable) {
            return Result::failure(error: 'No tienes acceso a este canal', code: 403);
        }
    }
}
