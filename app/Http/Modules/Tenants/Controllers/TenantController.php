<?php

namespace App\Http\Modules\Tenants\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Tenants\Requests\CreateTenantRequest;
use App\Http\Modules\Tenants\Requests\GetAllTenantRequest;
use App\Http\Modules\Tenants\Requests\UpdateTenantRequest;
use App\Http\Modules\Tenants\Services\CreateTenantService;
use App\Http\Modules\Tenants\Services\GetAllTenantService;
use App\Http\Modules\Tenants\Services\GetByIdTenantService;
use App\Http\Modules\Tenants\Services\UpdateTenantService;
use Illuminate\Http\JsonResponse;

class TenantController extends BaseController
{
    public function __construct(
        protected GetAllTenantService $getAllTenantService,
        protected GetByIdTenantService $getByIdTenantService,
        protected CreateTenantService $createTenantService,
        protected UpdateTenantService $updateTenantService,
    ) {}

    public function getAll(GetAllTenantRequest $request): JsonResponse
    {
        return $this->response($this->getAllTenantService->execute($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getByIdTenantService->execute($id));
    }

    public function store(CreateTenantRequest $request): JsonResponse
    {
        return $this->response($this->createTenantService->execute($request->validated()));
    }

    public function update(UpdateTenantRequest $request, string $id): JsonResponse
    {
        return $this->response($this->updateTenantService->execute($id, $request->validated()));
    }
}
