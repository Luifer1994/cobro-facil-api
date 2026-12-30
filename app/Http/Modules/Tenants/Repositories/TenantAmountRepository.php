<?php

namespace App\Http\Modules\Tenants\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\CashSessions\Models\CashSession;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\CollectionRoutes\Models\CollectionRoute;
use App\Http\Modules\Expenses\Models\Expense;
use App\Http\Modules\Expenses\Models\ExpenseCategory;
use App\Http\Modules\Settings\Models\BusinessSetting;
use App\Http\Modules\Users\Models\User;

/** La plata que hay en la base del negocio abierto: si ya hay movimientos no se puede cambiar de moneda. */
class TenantAmountRepository extends BaseRepository
{
    public function __construct(protected BusinessSetting $businessSetting)
    {
        parent::__construct($businessSetting);
    }

    /** ¿Ya empezó a trabajar? Con un cliente, una caja o un gasto, los montos y celulares guardados son de su país. */
    public function hasActivity(): bool
    {
        return Client::query()->exists() || CashSession::query()->exists() || Expense::query()->exists();
    }

    /** Al cambiar de moneda los topes y cargos en plata ya no valen: vuelven a cero y el redondeo al de la moneda nueva. */
    public function resetAmounts(int $rounding): void
    {
        foreach ($this->businessSetting->newQuery()->get() as $settings) {
            $settings->update(['rounding' => $rounding, 'late_fee' => null, 'loan_charges' => []]);
        }
        foreach (CollectionRoute::query()->get() as $route) {
            $route->update(['max_loan_amount' => null, 'max_portfolio' => null]);
        }
        foreach (ExpenseCategory::query()->whereNotNull('daily_cap')->get() as $category) {
            $category->update(['daily_cap' => null]);
        }
        foreach (User::query()->whereNotNull('loan_limit')->get() as $user) {
            $user->update(['loan_limit' => null]);
        }
    }
}
