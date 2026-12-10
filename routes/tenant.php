<?php

declare(strict_types=1);

use App\Http\Middleware\InitializeTenancyByHeader;
use Illuminate\Support\Facades\Route;

/*
| Rutas del negocio: /api/tenant/...
| El mismo archivo de routes/api se monta otra vez bajo este prefijo, con la tenancy ya abierta.
| Un archivo nuevo en routes/api queda en los dos sitios; la app decide cuál usar
| (lo central empieza por auth/; lo demás va al negocio).
*/

Route::middleware(['api', InitializeTenancyByHeader::class])->prefix('api/tenant')->group(function () {
    $load = function (string $dir) use (&$load) {
        foreach (glob($dir.'/*.php') ?: [] as $routeFile) {
            require $routeFile;
        }
        foreach (glob($dir.'/*', GLOB_ONLYDIR) ?: [] as $subDir) {
            $load($subDir);
        }
    };

    $load(base_path('routes/api'));
});
