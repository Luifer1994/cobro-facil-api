<?php

namespace App\Console\Commands;

use App\Http\Modules\Tenants\Repositories\TenantRepository;
use Database\Seeders\DemoCollectionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedDemoCommand extends Command
{
    protected $signature = 'tenants:demo {tenant : id del negocio} {--route= : id o nombre de la ruta (por defecto la primera activa sin topes)} {--clients=180} {--fresh : borra antes los datos de prueba (cédulas 1099…)}';

    protected $description = 'Llena un negocio con clientes y créditos de prueba que se cobran hoy (solo para desarrollo)';

    public function handle(TenantRepository $tenantRepository): int
    {
        if (app()->isProduction()) {
            $this->error('No se corre en producción.');

            return self::FAILURE;
        }

        $tenant = $tenantRepository->getById($this->argument('tenant'));
        if (! $tenant) {
            $this->error('No existe ese negocio.');

            return self::FAILURE;
        }

        tenancy()->initialize($tenant);
        try {
            if ($this->option('fresh')) {
                $this->info('Borrados '.DemoCollectionSeeder::wipe().' clientes de prueba.');
            }

            $wanted = $this->option('route');
            $route = DB::table('collection_routes')->where('is_active', true)
                ->when($wanted, fn ($query) => \Illuminate\Support\Str::isUuid($wanted) ? $query->where('id', $wanted) : $query->where('name', $wanted))
                ->when(! $wanted, fn ($query) => $query->orderByRaw('max_portfolio is not null')->orderBy('name'))
                ->first();
            if (! $route) {
                $this->error('No hay una ruta activa con ese id o nombre.');

                return self::FAILURE;
            }

            $seeder = app(DemoCollectionSeeder::class);
            $seeder->routeId = $route->id;
            $seeder->clients = max(1, (int) $this->option('clients'));
            $seeder->collectors = DB::table('collection_route_user')->where('collection_route_id', $route->id)->pluck('user_id')->all()
                ?: DB::table('users')->limit(1)->pluck('id')->all();

            $counts = $seeder->run();
            $this->info("Ruta {$route->name}: {$seeder->clients} clientes con su crédito.");
            $this->table(['Caso', 'Créditos'], collect($counts)->map(fn ($count, $case) => [$case, $count])->values()->all());

            return self::SUCCESS;
        } finally {
            tenancy()->end();
        }
    }
}
