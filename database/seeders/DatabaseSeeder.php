<?php

namespace Database\Seeders;

use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserEmailRepository;
use App\Http\Modules\Tenants\Services\CreateTenantService;
use App\Http\Modules\Tenants\Services\SeedCentralAccessService;
use App\Http\Modules\Tenants\Services\SeedTenantAccessService;
use App\Http\Modules\Users\Repositories\UserRepository;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(SeedCentralAccessService::class)->execute();

        $slug = env('SEED_TENANT_SLUG', 'demo');
        $email = env('SEED_TENANT_EMAIL', 'demo@cobrofacil.test');
        $payload = [
            'name' => env('SEED_TENANT_NAME', 'Demo'),
            'slug' => $slug,
            'email' => $email,
            'password' => env('SEED_TENANT_PASSWORD', 'password'),
            'admin_name' => 'Admin demo',
        ];

        $tenant = app(TenantRepository::class)->findBySlug($slug);

        if (! $tenant) {
            $result = app(CreateTenantService::class)->execute($payload);
            if (! $result->isSuccess()) {
                throw new \RuntimeException($result->getError().' '.$result->getMessage());
            }

            return;
        }

        tenancy()->initialize($tenant);
        try {
            if (! app(UserRepository::class)->getByEmail($email)) {
                app(SeedTenantAccessService::class)->execute($payload);
                app(TenantUserEmailRepository::class)->sync((string) $tenant->getTenantKey(), $email, true);
            }
        } finally {
            if (tenancy()->initialized ?? false) {
                tenancy()->end();
            }
        }
    }
}
