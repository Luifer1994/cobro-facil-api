<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Resources\TenantResource;
use App\Support\Result;

class GetAllTenantService extends BaseService
{
    public function __construct(private TenantRepository $tenantRepository) {}

    public function execute(array $data): Result
    {
        try {
            $active = array_key_exists('active', $data) && $data['active'] !== null ? (bool) $data['active'] : null;
            $tenants = $this->tenantRepository->getAll((int) ($data['limit'] ?? 10), $data['search'] ?? null, $active);
            $tenants->setCollection(
                $tenants->getCollection()->map(fn ($tenant) => (new TenantResource($tenant))->resolve())
            );

            return Result::success(data: $tenants, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
