<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Resources\TenantResource;
use App\Support\Result;

class GetByIdTenantService extends BaseService
{
    public function __construct(private TenantRepository $tenantRepository) {}

    public function execute(string $id): Result
    {
        try {
            $tenant = $this->tenantRepository->getById($id);
            if (! $tenant) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new TenantResource($tenant))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
