<?php

namespace App\Http\Modules\Push\Contracts;

use App\Http\Modules\Push\Support\PushMessage;

/** Envía una notificación a unos celulares. Firebase en producción; sin credenciales, nada. */
interface PushGatewayInterface
{
    /**
     * @param  array<int, string>  $tokens
     * @return array<int, string> Los tokens que ya no existen (app borrada, sesión cerrada): se olvidan.
     */
    public function send(PushMessage $message, array $tokens): array;
}
