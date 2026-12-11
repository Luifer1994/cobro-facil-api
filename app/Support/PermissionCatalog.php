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
    public const CENTRAL_OWNER_ROLE = 'super-admin';

    /** El dueño del negocio: tiene todo (los permisos nuevos le llegan solos) y no se edita. */
    public const TENANT_OWNER_ROLE = 'Administrador';

    /** Nombre viejo del rol del dueño (antes había un "Administrador" aparte): la migración los une. */
    public const LEGACY_OWNER_ROLE = 'Dueño';

    /**
     * El dueño de la plataforma: tiene todo en la plataforma y en cada negocio. Ni el rol ni sus usuarios salen en
     * listados (ver SeedRootAccessService y users.is_hidden).
     */
    public const ROOT_ROLE = 'root';

    /** Siempre tienen todos los permisos (los resincroniza el seeder) y no se editan. */
    public const PROTECTED_ROLES = [self::CENTRAL_OWNER_ROLE, self::TENANT_OWNER_ROLE, self::ROOT_ROLE];

    public const CENTRAL = [
        ['name' => 'dashboard-view', 'group' => 'dashboard', 'label' => 'Ver inicio'],
        ['name' => 'tenants-list', 'group' => 'tenants', 'label' => 'Ver negocios'],
        ['name' => 'tenants-show', 'group' => 'tenants', 'label' => 'Ver un negocio'],
        ['name' => 'tenants-create', 'group' => 'tenants', 'label' => 'Registrar negocios'],
        ['name' => 'tenants-update', 'group' => 'tenants', 'label' => 'Editar negocios'],
        // El equipo de la plataforma (soporte, ventas…): mismos módulos que en un negocio.
        ['name' => 'users-list', 'group' => 'users', 'label' => 'Ver usuarios'],
        ['name' => 'users-show', 'group' => 'users', 'label' => 'Ver un usuario'],
        ['name' => 'users-create', 'group' => 'users', 'label' => 'Crear usuarios'],
        ['name' => 'users-update', 'group' => 'users', 'label' => 'Editar usuarios'],
        ['name' => 'roles-list', 'group' => 'roles', 'label' => 'Ver roles'],
        ['name' => 'roles-show', 'group' => 'roles', 'label' => 'Ver un rol'],
        ['name' => 'roles-create', 'group' => 'roles', 'label' => 'Crear roles'],
        ['name' => 'roles-update', 'group' => 'roles', 'label' => 'Editar roles'],
        ['name' => 'audit-list', 'group' => 'audit', 'label' => 'Ver la bitácora'],
    ];

    public const TENANT = [
        ['name' => 'dashboard-view', 'group' => 'dashboard', 'label' => 'Ver inicio'],
        // Las cifras del negocio en el inicio (recaudo, cartera, utilidad, cobradores). Sin él, cada quien ve su día.
        ['name' => 'dashboard-business', 'group' => 'dashboard', 'label' => 'Ver las cifras del negocio'],
        ['name' => 'users-list', 'group' => 'users', 'label' => 'Ver usuarios'],
        ['name' => 'users-show', 'group' => 'users', 'label' => 'Ver un usuario'],
        ['name' => 'users-create', 'group' => 'users', 'label' => 'Crear usuarios'],
        ['name' => 'users-update', 'group' => 'users', 'label' => 'Editar usuarios'],
        ['name' => 'roles-list', 'group' => 'roles', 'label' => 'Ver roles'],
        ['name' => 'roles-show', 'group' => 'roles', 'label' => 'Ver un rol'],
        ['name' => 'roles-create', 'group' => 'roles', 'label' => 'Crear roles'],
        ['name' => 'roles-update', 'group' => 'roles', 'label' => 'Editar roles'],
        ['name' => 'settings-show', 'group' => 'settings', 'label' => 'Ver la configuración'],
        ['name' => 'settings-update', 'group' => 'settings', 'label' => 'Cambiar la configuración'],
        ['name' => 'payment-methods-list', 'group' => 'payment-methods', 'label' => 'Ver medios de pago'],
        ['name' => 'payment-methods-show', 'group' => 'payment-methods', 'label' => 'Ver un medio de pago'],
        ['name' => 'payment-methods-create', 'group' => 'payment-methods', 'label' => 'Agregar medios de pago'],
        ['name' => 'payment-methods-update', 'group' => 'payment-methods', 'label' => 'Editar medios de pago'],
        ['name' => 'routes-list', 'group' => 'routes', 'label' => 'Ver rutas'],
        ['name' => 'routes-show', 'group' => 'routes', 'label' => 'Ver una ruta'],
        ['name' => 'routes-create', 'group' => 'routes', 'label' => 'Crear rutas'],
        ['name' => 'routes-update', 'group' => 'routes', 'label' => 'Editar rutas'],
        // Sin este permiso el usuario solo trabaja (y cambia) entre las rutas que tiene asignadas.
        ['name' => 'routes-all-access', 'group' => 'routes', 'label' => 'Trabajar en todas las rutas'],
        ['name' => 'clients-list', 'group' => 'clients', 'label' => 'Ver clientes'],
        ['name' => 'clients-show', 'group' => 'clients', 'label' => 'Ver la ficha de un cliente'],
        ['name' => 'clients-create', 'group' => 'clients', 'label' => 'Registrar clientes'],
        ['name' => 'clients-update', 'group' => 'clients', 'label' => 'Editar clientes'],
        ['name' => 'clients-block', 'group' => 'clients', 'label' => 'Bloquear clientes'],
        ['name' => 'loans-list', 'group' => 'loans', 'label' => 'Ver créditos'],
        ['name' => 'loans-show', 'group' => 'loans', 'label' => 'Ver el detalle de un crédito'],
        ['name' => 'loans-create', 'group' => 'loans', 'label' => 'Prestar'],
        ['name' => 'loans-renew', 'group' => 'loans', 'label' => 'Renovar créditos'],
        // Aprueba lo que pasa el tope por préstamo de quien presta; con este permiso el propio tope no aplica.
        ['name' => 'loans-approve', 'group' => 'loans', 'label' => 'Aprobar créditos sobre el tope'],
        ['name' => 'loans-charges-edit', 'group' => 'loans', 'label' => 'Cambiar o quitar los cargos de un crédito'],
        // Cobrar: la ruta del día, registrar pagos y "no pagó". Ver pagos es el listado con fotos y medios.
        ['name' => 'payments-create', 'group' => 'payments', 'label' => 'Cobrar'],
        ['name' => 'payments-list', 'group' => 'payments', 'label' => 'Ver pagos'],
        ['name' => 'payments-void', 'group' => 'payments', 'label' => 'Anular pagos'],
        // Gastos de la ruta (gasolina, comida…): registrar, ver los de la ruta, anular y manejar categorías y topes.
        ['name' => 'expenses-create', 'group' => 'expenses', 'label' => 'Registrar gastos'],
        ['name' => 'expenses-list', 'group' => 'expenses', 'label' => 'Ver gastos'],
        ['name' => 'expenses-void', 'group' => 'expenses', 'label' => 'Anular gastos'],
        ['name' => 'expense-categories-manage', 'group' => 'expenses', 'label' => 'Categorías y topes de gastos'],
        // Liquidar a los cobradores: abrir su caja con la base, recargarla y cerrarla contando el efectivo.
        ['name' => 'cash-settle', 'group' => 'cash', 'label' => 'Liquidar y abrir cajas'],
        ['name' => 'cash-own', 'group' => 'cash', 'label' => 'Ver su propia caja (sin cerrarla)'],
        // La bitácora: solo el dueño (Administrador) la tiene; no va en Supervisor ni Cobrador.
        ['name' => 'audit-list', 'group' => 'audit', 'label' => 'Ver la bitácora'],
        // Mapa en vivo: dónde va cada cobrador y su rastro del día.
        ['name' => 'routes-live', 'group' => 'routes', 'label' => 'Ver el mapa en vivo'],
    ];

    /**
     * Roles con que nace cada negocio, además del Administrador (el dueño, con todo). Un permiso nuevo del catálogo solo
     * se suma a los roles que lo listan; la migración reset_default_roles los deja exactamente así.
     *
     * Supervisor: maneja la operación de todas las rutas (cobrar, prestar, aprobar, anular, clientes, gastos, en vivo y
     * las cifras), pero no administra el negocio: ni usuarios, ni roles, ni configuración, ni medios de pago, ni rutas.
     * Cobrador: solo lo suyo en sus rutas: su inicio, cobrar, ver sus pagos y créditos, prestar y renovar (registra al
     * cliente desde el crédito, sin el módulo de clientes) y registrar gastos.
     */
    public const TENANT_ROLES = [
        'Supervisor' => [
            'dashboard-view', 'dashboard-business',
            'routes-list', 'routes-show', 'routes-all-access', 'routes-live',
            'clients-list', 'clients-show', 'clients-create', 'clients-update', 'clients-block',
            'loans-list', 'loans-show', 'loans-create', 'loans-renew', 'loans-approve', 'loans-charges-edit',
            'payments-create', 'payments-list', 'payments-void',
            'expenses-create', 'expenses-list', 'expenses-void',
            'cash-own',
        ],
        'Cobrador' => [
            'dashboard-view',
            'payments-create', 'payments-list',
            'loans-list', 'loans-show', 'loans-create', 'loans-renew',
            'clients-create',
            'expenses-create',
            'cash-own',
        ],
    ];

    public const GROUP_LABELS = [
        'dashboard' => 'Inicio',
        'tenants' => 'Negocios',
        'users' => 'Usuarios',
        'roles' => 'Roles',
        'settings' => 'Configuración',
        'payment-methods' => 'Medios de pago',
        'routes' => 'Rutas',
        'clients' => 'Clientes',
        'loans' => 'Créditos',
        'payments' => 'Cobros',
        'expenses' => 'Gastos',
        'cash' => 'Caja',
        'audit' => 'Bitácora',
    ];
}
