<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\Result;

/** Lo que todo negocio tiene desde el primer día: sus reglas por defecto y el efectivo. */
class SeedTenantDefaultsService extends BaseService
{
    public function __construct(
        private BusinessSettingRepository $businessSettingRepository,
        private PaymentMethodRepository $paymentMethodRepository,
    ) {}

    public function execute(): Result
    {
        $this->businessSettingRepository->current();
        $this->paymentMethodRepository->ensureCash();

        return Result::success(message: 'Configuración inicial lista');
    }
}
