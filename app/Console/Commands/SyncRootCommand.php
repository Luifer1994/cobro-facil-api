<?php

namespace App\Console\Commands;

use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Services\SeedRootAccessService;
use Illuminate\Console\Command;

class SyncRootCommand extends Command
{
    protected $signature = 'root:sync';

    protected $description = 'Crea o pone al día el usuario root (ROOT_EMAIL) en la plataforma y en cada negocio, oculto';

    public function handle(TenantRepository $tenantRepository, SeedRootAccessService $seedRootAccessService): int
    {
        $central = $seedRootAccessService->execute();
        $this->line('Plataforma: '.($central->getMessage() ?: $central->getError()));
        if (! $central->isSuccess() || ! ($central->getData()['created'] ?? false)) {
            return $central->isSuccess() ? self::SUCCESS : self::FAILURE;
        }
        $hash = $central->getData()['hash'];
        $failed = false;
        foreach ($tenantRepository->get() as $tenant) {
            $result = $tenant->run(fn () => $seedRootAccessService->execute(['hash' => $hash, 'password' => null]));
            $failed = $failed || ! $result->isSuccess();
            $this->line("{$tenant->name}: ".($result->isSuccess() ? $result->getMessage() : $result->getError().' '.$result->getMessage()));
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
