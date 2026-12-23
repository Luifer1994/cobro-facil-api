<?php

namespace App\Http\Modules\Sync\Support;

use App\Http\Modules\Users\Models\User;

/**
 * Qué copia baja al celular según los permisos: nunca más de lo que la persona puede ver con señal.
 * - `route`: la cartera de la ruta (créditos, clientes con crédito ahí, pagos, visitas y gastos): quien cobra, presta o ve créditos.
 * - `clients`: todos los clientes del negocio, para quien tiene el módulo de clientes.
 * - `payments` / `expenses`: solo eso, para quien solo ve pagos o gastos.
 * Lo del negocio (configuración, medios de pago, categorías) y su propia caja bajan siempre.
 *
 * `key` viaja en el pull: si cambia (le dieron o quitaron un permiso), el celular baja su copia de nuevo.
 */
class SyncScope
{
    /** Permisos con que un celular sincroniza: alguna de sus pantallas funciona sin señal (los mismos de SYNC_PERMISSIONS en la app). */
    public const PERMISSIONS = [
        'payments-create', 'payments-list', 'loans-list', 'loans-create', 'loans-renew',
        'clients-list', 'clients-create', 'expenses-list', 'expenses-create', 'cash-own',
    ];

    private const ROUTE = ['payments-create', 'loans-list', 'loans-create', 'loans-renew', 'clients-create'];

    private function __construct(
        public readonly bool $route,
        public readonly bool $allClients,
        public readonly bool $payments,
        public readonly bool $expenses,
    ) {}

    public static function for(User $user): self
    {
        $route = $user->hasAnyPermission(self::ROUTE);

        return new self(
            route: $route,
            allClients: $user->hasAnyPermission(['clients-list']),
            payments: $route || $user->hasAnyPermission(['payments-list']),
            expenses: $route || $user->hasAnyPermission(['expenses-list', 'expenses-create']),
        );
    }

    public function key(): string
    {
        return implode('+', array_filter([
            $this->route ? 'route' : null,
            $this->allClients ? 'clients' : null,
            ! $this->route && $this->payments ? 'payments' : null,
            ! $this->route && $this->expenses ? 'expenses' : null,
        ])) ?: 'own';
    }
}
