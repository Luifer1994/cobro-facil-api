<?php

namespace App\Http\Middleware;

use App\Facades\Response as ResponseFacade;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ruta en la que trabaja el usuario (cobros, créditos, caja…), igual que la sede en Blyfast.
 * La app la manda en `X-Route-ID`; si no llega o no es una de sus rutas se usa la primera que tenga.
 * Queda en `app('active_route_id')`. Va después de `auth:api` (alias `route.active`).
 */
class SetActiveRouteMiddleware
{
    public function __construct(private CollectionRouteRepository $collectionRouteRepository) {}

    public function handle(Request $request, Closure $next): Response
    {
        $routes = $this->collectionRouteRepository->getForUser($request->user());
        if ($routes->isEmpty()) {
            return ResponseFacade::apiJson(message: 'No tienes rutas asignadas. Pide que te agreguen a una.', statusCode: Response::HTTP_FORBIDDEN);
        }

        $requested = $request->header('X-Route-ID');
        $route = $routes->firstWhere('id', $requested) ?? $routes->first();

        app()->instance('active_route_id', $route->id);
        $request->attributes->set('active_route_id', $route->id);

        return $next($request);
    }
}
