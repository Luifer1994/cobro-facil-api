<?php

namespace App\Http\Modules\Sync\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** La última posición de un cobrador, para el mapa "En vivo" (canal `tenant.{id}.live`, permiso routes-live). */
class PositionUpdated implements ShouldBroadcastNow
{
    public function __construct(public string $tenantId, public array $position) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("tenant.{$this->tenantId}.live");
    }

    public function broadcastAs(): string
    {
        return 'position.updated';
    }

    public function broadcastWith(): array
    {
        return $this->position;
    }
}
