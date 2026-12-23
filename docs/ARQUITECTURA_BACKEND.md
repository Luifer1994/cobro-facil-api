# Arquitectura backend

Reglas de Cobro Fácil, heredadas del esqueleto. La referencia es Blyfast: un módulo por dominio, un service por caso de uso, un controller que no decide nada.

**No dependen de la buena voluntad.** `tests/Architecture/ArchitectureTest.php` las revisa:

```bash
composer test:arch
# en Docker
docker exec cobro_facil_api php vendor/bin/phpunit --testsuite=Architecture
```

| Prueba | Qué falla |
|---|---|
| Un service, un `execute()` | Un service con otro método público, sin extender `BaseService` o con `execute()` que no devuelve `Result` |
| Sin consultas fuera del repository | `Modelo::query()`, `::where()`, `::find()`, `::create()`, `->newQuery()` o `DB::table()` dentro de un service o un controller |
| Controller de un `return` | Una acción con más de una sentencia, o un controller que no extiende `BaseController` |
| Bases | Un repository que no extiende `BaseRepository` o un request que no extiende `BaseFormRequest` |
| Rutas | Una ruta `api/*` que apunta a un closure, o una ruta privada sin `auth:api` o sin `permission:` |

Si una regla no aplica a un caso nuevo, se cambia la prueba y esta guía en el mismo commit; no se esquiva.

## 1. Dónde vive el código

```
app/Http/Bases/          BaseService, BaseController, BaseRepository, BaseFormRequest, BaseModel
app/Http/Modules/{Modulo}/
  Controllers/           {Sustantivo}Controller
  Services/              {Verbo}{Sustantivo}Service, uno por caso de uso
  Repositories/          {Sustantivo}Repository, el único lugar con consultas
  Requests/              {Verbo}{Sustantivo}Request
  Models/
  Resources/
app/Support/Result.php
routes/api/{Modulo}/     se cargan solas bajo /api y otra vez bajo /api/tenant
tests/Architecture/
```

No se agregan controllers planos en `app/Http/Controllers` para dominio. Módulos de arranque: Auth, Tenants, Users, RolesAndPermissions.

## 2. Un service, un `execute()`

El único método público es `execute()`. Los pasos internos son `private`. Si un paso es otro caso de uso, se llama a otro service por el constructor.

`execute()` devuelve `Result::success(...)` o `Result::failure(...)`, nunca un `JsonResponse`. Los textos salen de las constantes de `BaseService` (`MESSAGE_CREATED_SUCCESS`, etc.).

El service maneja la transacción (`DB::beginTransaction`, `commit`, `rollBack`). Las consultas no van ahí: las pide al repository.

```php
class CreateRoleService extends BaseService
{
    public function __construct(
        private RoleRepository $roleRepository,
        private PermissionRepository $permissionRepository,
    ) {}

    public function execute(array $data): Result
    {
        DB::beginTransaction();
        try {
            $role = $this->roleRepository->create(['name' => $data['name'], 'guard_name' => 'api']);
            $role->syncPermissions($this->permissionRepository->getByIds($data['permission_ids']));
            DB::commit();

            return Result::success(message: self::MESSAGE_CREATED_SUCCESS, data: (new RoleResource($role))->resolve());
        } catch (\Throwable $th) {
            DB::rollBack();

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
```

La contraseña se asigna en claro: el cast `hashed` del modelo la cifra. No uses `Hash::make` antes de guardar.

## 3. Controller de una línea

```php
public function store(CreateUserRequest $request): JsonResponse
{
    return $this->response($this->createUserService->execute($request->validated()));
}
```

`BaseController::response()` convierte el `Result` en `{ success, message, data }`. El login usa `inTenant()` porque todavía no hay token y el negocio llega en el cuerpo.

## 4. Repository

Toda consulta Eloquent vive aquí. `BaseRepository` ya trae `find`, `findOrFail`, `create`, `update`, `delete`, `updateOrCreate`, `firstOrCreate` y `get`. Lo específico se agrega con nombre de intención: `getByEmail`, `getByIds`, `slugExists`, `findBySlug`.

Listados: `getAll(int $limit, ?string $search)` con `when($search, …)`. Tope de página: 50, en `BasePaginateRequest`.

## 5. FormRequest

Cada entrada tiene su request y extiende `BaseFormRequest` (o `BasePaginateRequest` en listados). El 422 sale con el mismo sobre del API.

## 6. Rutas y permisos

`bootstrap/app.php` carga `routes/api` bajo `api`. `routes/tenant.php` carga los mismos archivos bajo `api/tenant` con `InitializeTenancyByHeader`.

El middleware de tenancy corre antes que `auth:api` (`prependToPriorityList`). Si se invierte, el usuario del negocio no se encuentra en la base central y un login válido responde 401.

Toda ruta fuera de `auth/` lleva `auth:api` y `permission:{permiso}`. El string es el mismo del menú y de la ruta de la app. El catálogo está en `App\Support\PermissionCatalog`.

## 7. Multi-tenant

- Una base por negocio, con prefijo `tenant_`.
- `Tenant` y `tenant_user_logins` viven en la conexión `central`. `tenant_user_logins` es el índice que dice en qué negocios existe un celular o un correo.
- Se entra con celular o correo en el mismo campo (`login`). `App\Support\LoginIdentifier` lo resuelve: 10 dígitos (con o sin +57) es celular; lo demás, correo. En un negocio el celular es obligatorio y el correo opcional; en el panel central, correo.
- Un registro que crea el sistema al dar de alta el negocio (el medio de pago "Efectivo") lleva `is_system = true`: no se edita ni se apaga. El service de editar responde 403 y la app oculta el botón de editar y muestra "Del sistema". Lo demás lo arma cada negocio: no hay catálogos fijos de bancos.
- Los archivos (logo y QR de los medios de pago, y lo que venga) van a Cloudflare R2 con el trait `App\Traits\CloudflareR2`, el mismo patrón de Blyfast. `BaseService` ya lo usa, así que cualquier service tiene a mano:
  - `uploadOptimizedImageToR2($file, $carpeta, $anchoMax, $calidad)`: imágenes. Las pasa a WebP y solo las achica, nunca las agranda.
  - `uploadFileToR2($ruta, $carpeta)`: cualquier otro archivo.
  - `deleteFile($url)`: borra por la URL guardada.
  - Las subidas devuelven `['success', 'url', 'key', 'error']`. Si `success` es falso, el service responde un error amable; el detalle técnico queda en el log.
- En la base se guarda la URL pública (`*_url`), no una ruta. Al reemplazar o quitar una imagen se borra la anterior del bucket; si el guardado falla, se borra lo que alcanzó a subir.
- El bucket es compartido (por ahora el de Blyfast). Todo va bajo `{BUCKET_FOLDER}/{tenant_id}/{carpeta}`, por ejemplo `cobro-facil/01a2…/payment-methods/uuid.webp`, y la carpeta la arma el trait (`r2Folder`). Variables en `.env`: `BUCKET_NAME`, `BUCKET_FOLDER`, `BUCKET_ENDPOINT`, `BUCKET_PUBLIC_URL`, `BUCKET_ID_ACCESS` y `BUCKET_ID_SECRET` (en `config('app.bucket')`).
- `php artisan tenants:refresh` pone al día permisos, roles, configuración inicial e índice de accesos de todos los negocios. El `DatabaseSeeder` hace lo mismo, así que corre en cada arranque del contenedor (`migrate`, `tenants:migrate`, `db:seed`).
- Manda el claim `tenant_id` del JWT. Si no viene, se usa `X-Tenant-ID`.
- `tenancy()->end()` al terminar, para vaciar la caché de permisos de Spatie.
- Alta de negocio: la hace el dueño de la plataforma (`super-admin`, sin negocio) desde "Negocios" en la app (`/api/tenants/*`, permisos `tenants-*` solo en `PermissionCatalog::CENTRAL`). Un negocio lleva nombre, documento (NIT con dígito de verificación, CC o CE; único, formato en `App\Support\DocumentNumber`), celular de 10 dígitos y un solo correo: el del negocio y el acceso de su administrador (al editar no cambia). `php artisan tenant:create "Nombre" correo clave --document=900123456-7 --phone=3001234567` hace lo mismo desde la consola. No hay registro público.
- `CACHE_STORE=file`. Con `database`, Spatie busca una tabla `cache` en la base del negocio.

### Ruta activa

- Cada usuario trabaja en una ruta a la vez, como la sede de Blyfast. La sesión (`SessionPresenter`) trae `routes`: todas las rutas activas si tiene `routes-all-access` (dueño y Administrador); si no, solo las que tiene asignadas.
- La app manda la elegida en `X-Route-ID`. El middleware `route.active` (`SetActiveRouteMiddleware`) la valida contra las rutas del usuario, si no viene o no es suya usa la primera, y la deja en `app('active_route_id')`. Sin rutas responde 403.
- Lo que es de una ruta (créditos, cobros, caja) lleva `route.active` y filtra por `app('active_route_id')`. Lo que es del negocio no.
- Los clientes son del negocio, no de una ruta: la cédula no se repite en todo el negocio. Un cliente está en una ruta porque tiene un crédito en ella, y puede estar en varias. Antes de registrar se busca por cédula (`clients/find-by-document/{cedula}`, 404 si no existe).

### Festivos

- Vienen de la API pública Nager.Date (`App\Support\NagerHolidayClient`) y se guardan en la tabla central `holidays`. `php artisan holidays:sync [años…]` trae el año actual y los dos siguientes; el scheduler lo corre el día 1 de cada mes, así que en producción tiene que correr `schedule:run` (cron) o `schedule:work`.
- `GET holidays/{año}` devuelve `[{ date, name }]`. Si el año no está guardado lo trae en ese momento.

### Créditos

- El plan de cuotas se calcula en `App\Support\LoanCalculator` y tiene que dar lo mismo que `src/lib/loan` de la app: `schedule()` arma las cuotas (días sin cobro, festivos y redondeo) y `status()` dice cuánto se debe hoy y si va al día, atrasado o en mora. `tests/Unit/LoanCalculatorTest.php` compara contra `tests/Fixtures/loan_schedules.json`, que sale del JS. Si cambias uno de los dos, regenera el fixture con `lib/loan` y corre el test.
- El "hoy" del negocio es `App\Support\BusinessDate::today()` (America/Bogota); el servidor corre en UTC. Montos para mensajes: `App\Support\Money::format()`.
- Un cliente tiene como mucho un crédito abierto (por aprobar o activo) por ruta. Para prestarle más se renueva: el nuevo monto tiene que ser mayor que el saldo, se le entrega la diferencia y el anterior queda `renewed`.
- `PrepareLoanService` valida todo antes de crear, renovar o aprobar: cliente sin bloquear, ruta activa, frecuencia habilitada, interés permitido (si quien presta no lo puede cambiar, va uno de la configuración), medios de entrega activos, tope por préstamo y tope en la calle de la ruta.
- Si el monto pasa el `loan_limit` de quien presta y no tiene `loans-approve`, el crédito queda `pending` y en una renovación el anterior sigue activo. Al aprobar, el plan se recalcula desde ese día y recién ahí se cierra el anterior. Rechazar guarda el motivo; no se borra nada.
- Cargos (seguro, papelería…): el negocio los define en `business_settings.loan_charges` (porcentaje o fijo, hasta 5) y `App\Support\LoanCharges` los valida y calcula. Se descuentan de lo que se entrega: el cliente debe el monto completo con interés y recibe `monto − saldo renovado − cargos`. Van también en las renovaciones. Solo con `loans-charges-edit` se cambian o quitan en un crédito; si no, van los de la configuración. Quedan en `loan_charges` y el total en `loans.charges_total`.
- La entrega puede salir por varios medios (`loan_disbursements`, hasta 5, sin repetir medio); las partes tienen que sumar lo entregado. Al aprobar, si el monto cambió, se ajusta la primera parte.
- El resumen del listado trae `charges` y `charges_by_name` (créditos entregados) para reportes y la caja.

### Cobros

- Módulo `Payments`: `payments` (uuid generado en el celular, así reenviar el mismo cobro no lo duplica), `payment_allocations` (cuánto fue a cada cuota) y `collection_visits` ("no pagó" con motivo). Todo es de la ruta activa.
- Reparto: `App\Support\PaymentAllocator::allocate()` primero lo vencido y lo de hoy (de la más vieja a la más nueva); lo que sobra va a las siguientes (`overpayment_mode = next`) o a las últimas (`last`). Tiene que dar lo mismo que `apply()` de `src/lib/loan`; `tests/Unit/PaymentAllocatorTest.php` lo cubre.
- `PaymentRepository::record()` guarda pago y reparto en una transacción con `lockForUpdate` sobre las cuotas; si cambiaron mientras tanto lanza `DomainException` (409). Cuando todo queda pagado el crédito pasa a `paid`.
- `CreatePaymentService` valida ruta activa, medio activo y que no pase el saldo; sube la evidencia a R2 (`payments/`) y guarda la distancia a la casa del cliente (`PaymentAllocator::distance`).
- Anular (`payments-void`) pide motivo y devuelve lo abonado a las cuotas; un crédito pagado vuelve a activo. No se borra nada.
- `payments/day` arma la ruta del día: pendientes (vencido + hoy, ordenados por atraso y distancia si llega la ubicación) y hechos (pagó o no pagó). `payments/context/{loanId}` trae crédito con cuotas, configuración, medios y motivos de "no pagó".
- Permisos: `payments-create` (cobrar), `payments-list`, `payments-void`. El recibo (`payments/show`) sirve con cualquiera de los dos primeros; los pagos de un crédito, con `payments-list` o `loans-show`.
- Casa del cliente desde el cobro: `POST clients/location/{id}` (`clients-update|payments-create`) guarda la ubicación del celular solo si el cliente no tiene pin y el GPS marca ± 100 m o menos (`SaveLocationClientService`). Moverla después es editar el cliente.
- Datos de prueba (nunca en producción): `php artisan tenants:demo {negocio} --clients=200 [--route=nombre] [--fresh]` crea clientes con cédula `1099…` y créditos con historia de pagos (al día, atrasado, mora, abonos, cobrado hoy, no pagó, semanal, por aprobar, pagados). `--fresh` borra antes los anteriores. Vive en `database/seeders/DemoCollectionSeeder.php`.

### Sesión al día y tiempo real

- `GET auth/me` devuelve lo mismo que el login (usuario, permisos, roles, rutas, negocio) sin token nuevo. La app lo llama al volver, cada 5 minutos y cuando recibe un aviso.
- Laravel Reverb corre en su contenedor (`cobro_facil_reverb`, puerto 8011 afuera). El API publica a `REVERB_HOST` dentro de la red de docker.
- Canales privados en `routes/channels.php` (se cargan en `AppServiceProvider`): `tenant.{negocio}` y `tenant.{negocio}.user.{usuario}`. Los firma `POST auth/broadcasting` con el JWT y `X-Tenant-ID`.
- `SessionNotifier` (después del commit) emite `session.changed`: al editar un rol (a todo el negocio, con los roles afectados), al editar o desactivar un usuario (a ese usuario) y al crear o editar rutas (a todo el negocio). Si Reverb no responde solo deja un aviso en el log.

### Notificaciones push (Firebase)

- Módulo `Push` (el de Blyfast): `kreait/firebase-php`, `PushGatewayFactory` elige `FirebasePushGateway` si hay `FIREBASE_CREDENTIALS` (cuenta de servicio del proyecto `cobro-facil-99ab8`: `base64:` + JSON, el JSON o la ruta del archivo) y `NullPushGateway` si no, así que local y tests no envían nada.
- `device_tokens` vive en la base del negocio: un token por celular; si otra cuenta entra en ese celular, pasa a ella. Firebase devuelve los tokens muertos y se borran solos.
- `POST auth/devices` y `POST auth/devices/remove` (`tenancy.header` + `auth:api`): van bajo `auth/` porque son de la sesión, como `auth/me`.
- Un aviso nuevo es una clase que implementa `PushNotification` (`recipients()` y `message()`) y se envía con `Push::notify(...)` después de guardar. Nunca rompe la acción: si falla, queda en el log. Sale por `SendPushJob` (con `QUEUE_CONNECTION=sync` en el mismo request; con una cola real, con reintentos y el negocio activo).
- Avisos actuales (`Loans/Notifications`): crédito por aprobar → a quienes tienen `loans-approve` en esa ruta, menos quien lo pidió; aprobado o rechazado → a quien lo pidió, si no fue quien lo revisó. Abren `/loans/{id}` en la app.
- Reverb sigue siendo el tiempo real con la app abierta; push es para cuando está cerrada o en segundo plano.

### Permisos por contexto

- `*-list` es tener el módulo. Lo que un flujo necesita de otro módulo se permite con el permiso del flujo: buscar por cédula y registrar clientes también con `loans-create`; ver un cliente también con `loans-create|loans-renew`.

### Sin conexión (módulo Sync)

Contrato con la app: `cobro-facil-app/docs/PLAN_SIN_CONEXION.md`.

- **`Syncable`** (`app/Traits`): cada insert o update toma `sync_version` de la secuencia global `sync_version_seq`; un borrado deja rastro en `sync_deletions`. Lo que cambia por dentro de un crédito (cuotas, pagos) sube su versión con `touchSync()`.
- **`sync/pull`** (`PullChangesService`): cambios de la ruta activa con versión mayor al cursor, por tabla y en orden, hasta `limit`; cursor seguro (si una tabla se llena, el cursor es la menor de las últimas versiones llenas) y ventana de asentamiento de 2 s. Baja solo lo que permiten los permisos (`SyncScope`). Serializa con `SyncSerializer` (los Resources de siempre + ids crudos + `sync_version`).
- **`sync/push`** (`PushCommandsService`): cada comando pasa por su handler (`Sync/Handlers`, uno por tipo) que valida con las reglas del FormRequest del endpoint (`CommandValidator`) y llama al service de siempre. Idempotente por id (`sync_commands`); `retry` no se guarda. Un cliente registrado sin señal que ya existía se une a su ficha (`ClientAliases`). La hora real llega en `recorded_at` y la decide `DeviceTime` (5 min al futuro, 7 días atrás).
- **`sync/positions`**, `sync/live`, `sync/trail`: el rastro GPS; la última posición sale por Reverb en `tenant.{id}.live` (`position.updated`, permiso routes-live).
- Un tipo nuevo de comando: handler en `Sync/Handlers`, registrarlo en `CommandHandlers::TYPES` y el mismo nombre en el manifiesto del módulo en la app (`src/modules/<m>/offline`).

### Gastos

`Expenses`: categorías del negocio con ícono, tope diario por ruta y foto obligatoria (se crean las de siempre la primera vez); gastos de la ruta activa (registrar, listar por rango, resumen por categoría, anular). Permisos `expenses-create`, `expenses-list`, `expenses-void`, `expense-categories-manage`.

### Liquidación (cajas)

`CashSessions`: la caja es de la persona, no de la ruta (sirve en todas sus rutas). Quien liquida la abre con su base (una abierta por persona; varias al día), la recarga y la liquida con el efectivo contado. La cuenta (`CashAccount`) sale de lo que hizo el cobrador mientras la caja estuvo abierta: base + recargas + cobrado en efectivo − créditos entregados en efectivo − gastos. Al cerrar se guarda la foto de la cuenta. Permiso `cash-settle`. El cobrador recibe su caja en el pull.

Sin caja abierta nadie cobra, presta ni gasta (`EnsureCashOpenService`): tampoco el supervisor ni el administrador. Quien liquida ve y abre las cajas de quienes trabajan en sus rutas y la suya. El tablero muestra por persona la caja abierta, las liquidadas del día y el total del día; `get-all` es el historial (rango, persona, solo con diferencia). Con `cash-own` cada uno ve su caja (solo ver; la cierra quien liquida). Medios de pago: efectivo, del negocio (el cliente le paga directo al negocio; `payment_method_user` limita a quiénes se les muestra al cobrar, sin nadie es para todos) y cuentas personales (`owner_id`: el Nequi de un cobrador, donde le consignan y desde donde presta o paga; las registra el administrador o el mismo usuario en `payment-methods/mine`). Cobrar: efectivo, sus cuentas y los del negocio que tenga asignados. Prestar y gastar: solo lo que tiene en sus manos (efectivo y sus cuentas; quien liquida también las del negocio). La caja lleva un saldo por cuenta (`cash_session_accounts`): la base se reparte entre efectivo y sus cuentas, las recargas dicen a qué cuenta llegan, y al liquidar cada cuenta guarda lo esperado, lo que tenía, lo que entregó (en mano o a una cuenta del negocio) y lo que le quedó, que es la base sugerida de la siguiente caja. Lo cobrado en cuentas del negocio va aparte (`other_methods`). El celular no deja gastar ni prestar más de lo que hay en la cuenta.

### Roles

`PermissionCatalog`: super-admin (central), Administrador (dueño del negocio, todos los permisos, protegido), Supervisor y Cobrador. La migración `reset_default_roles` deja los negocios existentes así (une el viejo Dueño con Administrador).

### Panel

`Dashboard` (`GET dashboard/business`): sobre las rutas que ve el usuario, cada bloque según el permiso de lo que muestra (payments-list, loans-list, expenses-list, routes-live, loans-approve), nunca por rol. Las cifras salen en SQL en `DashboardRepository`.

## 8. Checklist de un caso de uso nuevo

1. Repository con la consulta, con nombre de intención.
2. Service con un solo `execute()` que devuelve `Result`.
3. FormRequest si hay entrada.
4. Controller de una línea.
5. Ruta en `routes/api/{Modulo}` con `auth:api` y `permission:`.
6. El permiso en `PermissionCatalog`, en el menú y en la ruta de la app.
7. `composer test:arch` en verde.
