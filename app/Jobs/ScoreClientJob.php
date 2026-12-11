<?php

namespace App\Jobs;

use App\Http\Modules\Clients\Services\ScoreClientService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Recalcula el puntaje de un cliente cuando cambia cómo va pagando (lo lanza ClientScoreObserver, después del commit). */
class ScoreClientJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $clientId) {}

    public function handle(ScoreClientService $scoreClientService): void
    {
        $scoreClientService->execute($this->clientId);
    }
}
