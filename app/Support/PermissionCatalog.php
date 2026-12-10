<?php

namespace App\Support;

/**
 * Único catálogo de permisos de la app. Cada módulo nuevo agrega los suyos aquí
 * y el seeder (o tenant:create) los crea en la base que corresponda.
 *
 * El nombre es {recurso}-{accion}: el mismo string va en la ruta, en el menú y en el guard.
 */
class PermissionCatalog
{
    public const CENTRAL = [
        ['name' => 'dashboard-view', 'group' => 'dashboard', 'label' => 'Ver inicio'],
    ];

    public const TENANT = [
        ['name' => 'dashboard-view', 'group' => 'dashboard', 'label' => 'Ver inicio'],
        ['name' => 'users-list', 'group' => 'users', 'label' => 'Ver usuarios'],
        ['name' => 'users-show', 'group' => 'users', 'label' => 'Ver un usuario'],
        ['name' => 'users-create', 'group' => 'users', 'label' => 'Crear usuarios'],
        ['name' => 'users-update', 'group' => 'users', 'label' => 'Editar usuarios'],
        ['name' => 'roles-list', 'group' => 'roles', 'label' => 'Ver roles'],
        ['name' => 'roles-show', 'group' => 'roles', 'label' => 'Ver un rol'],
        ['name' => 'roles-create', 'group' => 'roles', 'label' => 'Crear roles'],
        ['name' => 'roles-update', 'group' => 'roles', 'label' => 'Editar roles'],
    ];

    public const GROUP_LABELS = [
        'dashboard' => 'Inicio',
        'users' => 'Usuarios',
        'roles' => 'Roles',
    ];
}
