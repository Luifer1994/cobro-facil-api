<?php

namespace App\Http\Modules\Auth\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** La app escucha `session.changed` y vuelve a pedir `auth/me`. `roles` vacío: aplica a todos los del canal. */
class SessionChanged implements ShouldBroadcastNow
{
    public function __construct(
        public string $channel,
        public string $reason,
        public array $roles = [],
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel($this->channel);
    }

    public function broadcastAs(): string
    {
        return 'session.changed';
    }

    public function broadcastWith(): array
    {
        return ['reason' => $this->reason, 'roles' => $this->roles];
    }
}
