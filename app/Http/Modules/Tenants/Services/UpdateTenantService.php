<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Tenants\Models\Tenant;
use App\Http\Modules\Tenants\Repositories\TenantAmountRepository;
use App\Http\Modules\Tenants\Repositories\TenantRepository;
use App\Http\Modules\Tenants\Resources\TenantResource;
use App\Support\Country;
use App\Support\Result;

class UpdateTenantService extends BaseService
{
    public function __construct(private TenantRepository $tenantRepository, private TenantAmountRepository $amountRepository) {}

    public function execute(string $id, array $data): Result
    {
        try {
            $current = $this->tenantRepository->getById($id);
            if (! $current) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            // Sin país en el request (una app sin actualizar) se queda el que tenía.
            $country = isset($data['country']) ? Country::of($data['country'], $data['currency'] ?? null) : Country::of($current->country, $current->currency);
            $moved = $country->code !== $current->country || $country->currency !== $current->currency;
            if ($moved && $this->hasActivity($current)) {
                return Result::failure(error: 'Este negocio ya tiene clientes o movimientos: no se puede cambiar su país ni su moneda.', code: 422);
            }

            $timezone = $data['timezone'] ?? ($moved ? $country->timezones()[0] : $current->timezone);
            $tenant = $this->tenantRepository->update($id, [
                'name' => $data['name'],
                'document_type' => $data['document_type'],
                'document_number' => $data['document_number'],
                'phone' => $data['phone'],
                'country' => $country->code,
                'currency' => $country->currency,
                'timezone' => $timezone,
                'is_active' => (bool) $data['is_active'],
            ]);
            if ($moved) {
                $tenant->run(fn () => $this->amountRepository->resetAmounts($country->money()['rounding']));
            }

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new TenantResource($tenant))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }

    private function hasActivity(Tenant $tenant): bool
    {
        return (bool) $tenant->run(fn () => $this->amountRepository->hasActivity());
    }
}
