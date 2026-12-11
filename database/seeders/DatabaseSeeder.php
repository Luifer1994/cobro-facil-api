<?php

namespace Database\Seeders;

use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Services\CreateTenantService;
use App\Http\Modules\Tenants\Services\RefreshTenantService;
use App\Http\Modules\Tenants\Services\SeedCentralAccessService;
use App\Http\Modules\Tenants\Services\SeedTenantAccessService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(SeedCentralAccessService::class)->execute();

        $slug = env('SEED_TENANT_SLUG', 'demo');
        $email = env('SEED_TENANT_EMAIL', 'demo@cobrofacil.test');
        $contact = [
            'document_type' => 'NIT',
            'document_number' => env('SEED_TENANT_DOCUMENT', '900123456-7'),
            'email' => $email,
            'phone' => env('SEED_TENANT_PHONE', '3001234567'),
        ];
        $payload = [
            ...$contact,
            'name' => env('SEED_TENANT_NAME', 'Demo'),
            'slug' => $slug,
            'password' => env('SEED_TENANT_PASSWORD', 'password'),
            'admin_name' => 'Admin demo',
        ];

        $tenants = app(TenantRepository::class);
        $tenant = $tenants->findBySlug($slug);

        if (! $tenant) {
            $result = app(CreateTenantService::class)->execute($payload);
            if (! $result->isSuccess()) {
                throw new \RuntimeException($result->getError().' '.$result->getMessage());
            }
        } else {
            if (! $tenant->document_number) {
                $tenants->update($tenant->getTenantKey(), $contact);
            }

            tenancy()->initialize($tenant);
            try {
                app(SeedTenantAccessService::class)->execute($payload);
            } finally {
                tenancy()->end();
            }
        }

        foreach ($tenants->get() as $each) {
            $result = app(RefreshTenantService::class)->execute($each);
            if (! $result->isSuccess()) {
                throw new \RuntimeException($result->getError().' '.$result->getMessage());
            }
        }

        // El dueño de la plataforma (ROOT_EMAIL): en la plataforma y en cada negocio, oculto.
        Artisan::call('root:sync');
    }
}
