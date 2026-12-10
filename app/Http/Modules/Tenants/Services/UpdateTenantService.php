<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Resources\TenantResource;
use App\Support\Result;

class UpdateTenantService extends BaseService
{
    public function __construct(private TenantRepository $tenantRepository) {}

    public function execute(string $id, array $data): Result
    {
        try {
            if (! $this->tenantRepository->getById($id)) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            $tenant = $this->tenantRepository->update($id, [
                'name' => $data['name'],
                'document_type' => $data['document_type'],
                'document_number' => $data['document_number'],
                'phone' => $data['phone'],
                'is_active' => (bool) $data['is_active'],
            ]);

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new TenantResource($tenant))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
