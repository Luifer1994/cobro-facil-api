<?php

namespace App\Console\Commands;

use App\Http\Modules\Clients\Services\ScoreClientService;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use Illuminate\Console\Command;

class ScoreClientsCommand extends Command
{
    protected $signature = 'clients:score';

    protected $description = 'Recalcula el puntaje de cómo paga de los clientes de cada negocio (las cuotas se vencen solas)';

    public function handle(TenantRepository $tenantRepository, ScoreClientService $scoreClientService): int
    {
        $failed = false;
        foreach ($tenantRepository->get() as $tenant) {
            $result = $tenant->run(fn () => $scoreClientService->execute());
            if ($result->isSuccess()) {
                $this->info("{$tenant->name}: {$result->getMessage()}");

                continue;
            }
            $failed = true;
            $this->error("{$tenant->name}: {$result->getError()} {$result->getMessage()}");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
