<?php

namespace App\Http\Modules\Push\Gateways;

use App\Http\Modules\Push\Contracts\PushGatewayInterface;
use App\Http\Modules\Push\Support\PushMessage;

/** Sin credenciales de Firebase: no se envía nada (local, tests o mientras se configura). */
class NullPushGateway implements PushGatewayInterface
{
    public function send(PushMessage $message, array $tokens): array
    {
        return [];
    }
}
