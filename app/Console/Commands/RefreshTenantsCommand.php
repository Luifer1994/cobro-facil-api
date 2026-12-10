<?php

namespace App\Console\Commands;

use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Services\RefreshTenantService;
use Illuminate\Console\Command;

class RefreshTenantsCommand extends Command
{
    protected $signature = 'tenants:refresh';

    protected $description = 'Pone al día permisos, roles, configuración inicial e índice de accesos de todos los negocios';

    public function handle(TenantRepository $tenantRepository, RefreshTenantService $refreshTenantService): int
    {
        $failed = false;

        foreach ($tenantRepository->get() as $tenant) {
            $result = $refreshTenantService->execute($tenant);
            if ($result->isSuccess()) {
                $this->info($result->getMessage());

                continue;
            }

            $failed = true;
            $this->error($result->getError().': '.$result->getMessage());
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
