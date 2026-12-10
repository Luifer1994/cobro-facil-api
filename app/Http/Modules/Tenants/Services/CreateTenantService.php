<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserEmailRepository;
use App\Support\Result;
use Illuminate\Support\Str;

class CreateTenantService extends BaseService
{
    public function __construct(
        private SeedTenantAccessService $seedTenantAccessService,
        private TenantRepository $tenantRepository,
        private TenantUserEmailRepository $tenantUserEmailRepository,
    ) {}

    public function execute(array $data): Result
    {
        $slug = Str::slug($data['slug'] ?? $data['name']);

        if ($this->tenantRepository->slugExists($slug)) {
            return Result::failure(error: 'Ya existe un negocio con ese identificador');
        }

        $started = false;

        try {
            $tenant = $this->tenantRepository->create([
                'name' => $data['name'],
                'slug' => $slug,
                'is_active' => true,
            ]);

            tenancy()->initialize($tenant);
            $started = true;

            $seed = $this->seedTenantAccessService->execute($data);
            $user = $seed->getData();

            $this->tenantUserEmailRepository->sync((string) $tenant->getTenantKey(), $user->email, true);

            return Result::success(message: 'Negocio creado', data: $tenant->toLimitedArray());
        } catch (\Throwable $th) {
            return Result::failure(error: 'No se pudo crear el negocio', message: $th->getMessage());
        } finally {
            if ($started && (tenancy()->initialized ?? false)) {
                tenancy()->end();
            }
        }
    }
}
