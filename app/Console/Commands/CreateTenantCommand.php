<?php

namespace App\Console\Commands;

use App\Http\Modules\Tenants\Services\CreateTenantService;
use Illuminate\Console\Command;

class CreateTenantCommand extends Command
{
    protected $signature = 'tenant:create {name} {email} {password} {--slug=} {--document-type=NIT} {--document=} {--phone=} {--country=CO} {--currency=}';

    protected $description = 'Crea un negocio, su base y el primer administrador';

    public function handle(CreateTenantService $createTenantService): int
    {
        $result = $createTenantService->execute([
            'name' => $this->argument('name'),
            'slug' => $this->option('slug') ?: $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => $this->argument('password'),
            'document_type' => $this->option('document') ? $this->option('document-type') : null,
            'document_number' => $this->option('document'),
            'phone' => $this->option('phone'),
            'country' => mb_strtoupper($this->option('country')),
            'currency' => $this->option('currency') ? mb_strtoupper($this->option('currency')) : null,
            'admin_name' => $this->argument('name'),
        ]);

        if (! $result->isSuccess()) {
            $this->error($result->getError().($result->getMessage() ? ': '.$result->getMessage() : ''));

            return self::FAILURE;
        }

        $tenant = $result->getData();
        $this->info("Negocio {$tenant['name']} ({$tenant['id']}) listo.");

        return self::SUCCESS;
    }
}
