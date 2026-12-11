<?php

namespace App\Http\Modules\Tenants\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Expenses\Repositories\ExpenseCategoryRepository;
use App\Http\Modules\PaymentMethods\Repositories\PaymentMethodRepository;
use App\Http\Modules\Payments\Repositories\VisitNoteRepository;
use App\Http\Modules\Settings\Repositories\BusinessSettingRepository;
use App\Support\Result;

/**
 * Lo que todo negocio tiene desde que se crea: sus reglas por defecto, el efectivo, las categorías de gasto y las notas
 * rápidas del "no pagó". Corre al crear el negocio y en tenants:refresh (no duplica: solo crea lo que falta).
 */
class SeedTenantDefaultsService extends BaseService
{
    public function __construct(
        private BusinessSettingRepository $businessSettingRepository,
        private PaymentMethodRepository $paymentMethodRepository,
        private ExpenseCategoryRepository $expenseCategoryRepository,
        private VisitNoteRepository $visitNoteRepository,
    ) {}

    public function execute(): Result
    {
        $this->businessSettingRepository->current();
        $this->paymentMethodRepository->ensureCash();
        $this->expenseCategoryRepository->ensureDefaults();
        $this->visitNoteRepository->ensureDefaults();

        return Result::success(message: 'Configuración inicial lista');
    }
}
