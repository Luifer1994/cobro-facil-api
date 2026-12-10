# cobro-facil-api

API de Cobro Fácil. Laravel 13, PostgreSQL, stancl/tenancy, JWT y Spatie Permission. Arranca del [esqueleto](https://github.com/Luifer1994/skeleton-api).

Un caso de uso = un service con un solo método público `execute()`. El controller responde el `Result`. Las consultas viven en el repository. El detalle está en [docs/ARQUITECTURA_BACKEND.md](docs/ARQUITECTURA_BACKEND.md).

`composer test:arch` comprueba esas reglas, además de que toda ruta privada pida `auth:api` y `permission:`.

Módulos de arranque: Auth, Tenants, Users, RolesAndPermissions.

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
```

Accesos sembrados, contraseña `password`: `demo@cobrofacil.test` (negocio Demo) y `admin@cobrofacil.test` (panel central).

No hay registro público. Los negocios los registra el dueño de la plataforma (`admin@cobrofacil.test`) en "Negocios" de la app, o por consola: `php artisan tenant:create "Nombre" correo@dominio.com clave`.

Solo español: `APP_LOCALE=es` y los mensajes de validación en `lang/es`.
