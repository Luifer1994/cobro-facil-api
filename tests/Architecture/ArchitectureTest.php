<?php

namespace Tests\Architecture;

use App\Http\Bases\BaseController;
use App\Http\Bases\BaseFormRequest;
use App\Http\Bases\BaseRepository;
use App\Http\Bases\BaseService;
use App\Support\Result;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class ArchitectureTest extends TestCase
{
    private const ELOQUENT_STATIC = '/\b[A-Z]\w*::(query|where|whereIn|find|findOrFail|first|firstOrCreate|updateOrCreate|create|all)\(/';

    private const RAW_QUERY = '/->newQuery\(|DB::(table|select|insert|update|delete|statement|raw)\b/';

    public function test_cada_service_tiene_un_solo_metodo_publico_execute_que_devuelve_result(): void
    {
        foreach ($this->classesIn('Services') as $class) {
            $reflection = new ReflectionClass($class);

            $this->assertTrue($reflection->isSubclassOf(BaseService::class), "$class debe extender BaseService.");
            $this->assertStringEndsWith('Service', $reflection->getShortName(), "$class debe terminar en Service.");

            $public = collect($reflection->getMethods(ReflectionMethod::IS_PUBLIC))
                ->filter(fn (ReflectionMethod $method) => $method->getDeclaringClass()->getName() === $class)
                ->reject(fn (ReflectionMethod $method) => $method->isConstructor())
                ->map(fn (ReflectionMethod $method) => $method->getName())
                ->values()
                ->all();

            $this->assertSame(['execute'], $public, "$class solo puede exponer execute(). Lo demás va en métodos privados u otro service.");
            $this->assertSame(Result::class, (string) $reflection->getMethod('execute')->getReturnType(), "$class::execute() debe devolver Result.");
        }
    }

    public function test_services_y_controllers_no_consultan_la_base_directo(): void
    {
        foreach ([...$this->classesIn('Services'), ...$this->classesIn('Controllers')] as $class) {
            $source = file_get_contents((new ReflectionClass($class))->getFileName());

            $this->assertDoesNotMatchRegularExpression(self::ELOQUENT_STATIC, $source, "$class consulta un modelo directo. Esa consulta va en el repository.");
            $this->assertDoesNotMatchRegularExpression(self::RAW_QUERY, $source, "$class arma una consulta. Esa consulta va en el repository.");
        }
    }

    public function test_cada_accion_del_controller_es_un_solo_return(): void
    {
        foreach ($this->classesIn('Controllers') as $class) {
            $reflection = new ReflectionClass($class);

            $this->assertTrue($reflection->isSubclassOf(BaseController::class), "$class debe extender BaseController.");

            $lines = file($reflection->getFileName());
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class || $method->isConstructor()) {
                    continue;
                }

                $source = implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
                $body = trim(Str::between($source, '{', strrchr($source, '}')));

                $this->assertStringStartsWith('return ', $body, "$class::{$method->getName()} debe ser un solo return que llama a un service.");
                $this->assertSame(1, substr_count($body, ';'), "$class::{$method->getName()} tiene lógica. Muévela a un service.");
            }
        }
    }

    public function test_repositories_y_requests_extienden_su_base(): void
    {
        foreach ($this->classesIn('Repositories') as $class) {
            $this->assertTrue(is_subclass_of($class, BaseRepository::class), "$class debe extender BaseRepository.");
            $this->assertStringEndsWith('Repository', class_basename($class));
        }

        foreach ($this->classesIn('Requests') as $class) {
            $this->assertTrue(is_subclass_of($class, BaseFormRequest::class), "$class debe extender BaseFormRequest.");
            $this->assertStringEndsWith('Request', class_basename($class));
        }
    }

    public function test_cada_ruta_privada_pide_sesion_y_permiso(): void
    {
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! Str::startsWith($uri, 'api/')) {
                continue;
            }

            $action = $route->getActionName();
            $this->assertStringStartsWith('App\\Http\\Modules\\', $action, "La ruta $uri debe apuntar a un controller de un módulo, no a un closure.");

            if (Str::startsWith($uri, ['api/auth/', 'api/tenant/auth/'])) {
                continue;
            }

            $middleware = $route->gatherMiddleware();
            // Lo público (festivos para la página) no pide sesión, pero sí tope de consultas.
            if (Str::startsWith($uri, ['api/public/', 'api/tenant/public/'])) {
                $this->assertNotEmpty(array_filter($middleware, fn ($name) => Str::startsWith($name, 'throttle:')), "La ruta $uri necesita throttle.");

                continue;
            }

            $this->assertContains('auth:api', $middleware, "La ruta $uri necesita auth:api.");
            $this->assertNotEmpty(
                array_filter($middleware, fn ($name) => Str::startsWith($name, 'permission:')),
                "La ruta $uri necesita permission:{permiso} con el mismo string del menú."
            );
            $checked++;
        }

        $this->assertGreaterThan(0, $checked);
    }

    /** @return list<class-string> */
    private function classesIn(string $folder): array
    {
        $classes = [];

        foreach (glob(app_path("Http/Modules/*/$folder/*.php")) ?: [] as $file) {
            $relative = Str::after($file, app_path().DIRECTORY_SEPARATOR);
            $classes[] = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $relative);
        }

        $this->assertNotEmpty($classes, "No hay clases en Modules/*/$folder.");

        return $classes;
    }
}
