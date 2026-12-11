<?php

namespace App\Http\Modules\CollectionRoutes\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Auth\Support\SessionNotifier;
use App\Http\Modules\CollectionRoutes\Repositories\CollectionRouteRepository;
use App\Http\Modules\CollectionRoutes\Resources\CollectionRouteResource;
use App\Support\AuditTrail;
use App\Support\Result;
use Illuminate\Support\Facades\DB;

class UpdateCollectionRouteService extends BaseService
{
    public function __construct(
        private CollectionRouteRepository $collectionRouteRepository,
        private SessionNotifier $sessionNotifier,
    ) {}

    public function execute(string $id, array $data): Result
    {
        DB::beginTransaction();

        try {
            if (! $this->collectionRouteRepository->getById($id)) {
                DB::rollBack();

                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            $route = $this->collectionRouteRepository->update($id, [
                'name' => trim($data['name']),
                'color' => $data['color'],
                'max_loan_amount' => $data['max_loan_amount'] ?? null,
                'max_portfolio' => $data['max_portfolio'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
            $before = $route->users()->pluck('name')->sort()->values()->all();
            $this->collectionRouteRepository->syncCollectors($route, $data['user_ids'] ?? []);
            $after = $route->users()->pluck('name')->sort()->values()->all();
            if ($before !== $after) {
                AuditTrail::record(['category' => 'config', 'action' => 'route.collectors_changed', 'summary' => "cambió quién cobra la ruta {$route->name}", 'detail' => (implode(', ', $before) ?: 'nadie').' → '.(implode(', ', $after) ?: 'nadie'), 'route_id' => $route->id], $route);
            }
            DB::commit();
            $this->sessionNotifier->tenant(SessionNotifier::ROUTES_UPDATED);

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new CollectionRouteResource($route->load('users:id,name')))->resolve());
        } catch (\Throwable $th) {
            DB::rollBack();

            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
