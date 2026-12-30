<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Repositories\TenantUserLoginRepository;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\Country;
use App\Support\Result;
use Illuminate\Support\Str;

class CreateTenantService extends BaseService
{
    public function __construct(
        private SeedTenantAccessService $seedTenantAccessService,
        private TenantRepository $tenantRepository,
        private TenantUserLoginRepository $tenantUserLoginRepository,
        private SeedRootAccessService $seedRootAccessService,
        private UserRepository $userRepository,
    ) {}

    public function execute(array $data): Result
    {
        $slug = $this->uniqueSlug(Str::slug($data['slug'] ?? $data['name']));
        $started = false;
        $country = Country::of($data['country'] ?? null, $data['currency'] ?? null);

        try {
            $tenant = $this->tenantRepository->create([
                'name' => $data['name'],
                'slug' => $slug,
                'document_type' => $data['document_type'] ?? null,
                'document_number' => $data['document_number'] ?? null,
                'email' => mb_strtolower($data['email']),
                'phone' => $data['phone'] ?? null,
                'country' => $country->code,
                'currency' => $country->currency,
                'timezone' => $data['timezone'] ?? $country->timezones()[0],
                'is_active' => true,
            ]);

            // El dueño de la plataforma entra también a este negocio, con su misma contraseña (oculto).
            $rootHash = config('app.root.email') ? $this->userRepository->getByEmail(config('app.root.email'))?->getAuthPassword() : null;

            tenancy()->initialize($tenant);
            $started = true;

            $seed = $this->seedTenantAccessService->execute($data);
            $user = $seed->getData();

            $this->tenantUserLoginRepository->sync((string) $tenant->getTenantKey(), $user->id, $user->email, $user->phone, true);
            if ($rootHash) {
                $this->seedRootAccessService->execute(['hash' => $rootHash]);
            }

            return Result::success(message: 'Negocio creado', data: $tenant->toLimitedArray());
        } catch (\Throwable $th) {
            return Result::failure(error: 'No se pudo crear el negocio', message: $th->getMessage());
        } finally {
            if ($started && (tenancy()->initialized ?? false)) {
                tenancy()->end();
            }
        }
    }

    /** Dos negocios pueden llamarse igual (los distingue el documento): el identificador se numera. */
    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        for ($suffix = 2; $this->tenantRepository->slugExists($slug); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
