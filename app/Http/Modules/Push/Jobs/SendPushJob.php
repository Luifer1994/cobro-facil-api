<?php

namespace App\Http\Modules\Push\Jobs;

use App\Http\Modules\Push\Contracts\PushGatewayInterface;
use App\Http\Modules\Push\Repositories\DeviceTokenRepository;
use App\Http\Modules\Push\Support\PushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Toda notificación sale por la cola (con el negocio activo, por QueueTenancyBootstrapper): con una cola real la acción
 * responde de una y, si Firebase falla, se reintenta. Con QUEUE_CONNECTION=sync sale en el mismo request.
 */
class SendPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    /**
     * @param  array<int, string>  $userIds
     * @param  array<string, string|int|null>  $message  PushMessage::toArray()
     */
    public function __construct(public array $userIds, public array $message) {}

    public function handle(PushGatewayInterface $gateway, DeviceTokenRepository $deviceTokenRepository): void
    {
        $tokens = $deviceTokenRepository->tokensFor($this->userIds);

        if ($tokens === []) {
            return;
        }

        $deviceTokenRepository->forget($gateway->send(PushMessage::fromArray($this->message), $tokens));
    }
}
