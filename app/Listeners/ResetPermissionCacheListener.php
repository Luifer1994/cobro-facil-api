<?php

namespace App\Listeners;

use Spatie\Permission\PermissionRegistrar;

/**
 * Spatie guarda los permisos en caché de proceso. En multi-tenant hay que vaciarla
 * al entrar y al salir de un negocio: si no, el request siguiente lee los del anterior.
 */
class ResetPermissionCacheListener
{
    public function handle($event): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
