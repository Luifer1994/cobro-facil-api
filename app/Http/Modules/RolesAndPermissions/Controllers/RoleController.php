<?php

namespace App\Http\Modules\RolesAndPermissions\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\RolesAndPermissions\Requests\CreateRoleRequest;
use App\Http\Modules\RolesAndPermissions\Requests\GetAllRoleRequest;
use App\Http\Modules\RolesAndPermissions\Requests\UpdateRoleRequest;
use App\Http\Modules\RolesAndPermissions\Services\CreateRoleService;
use App\Http\Modules\RolesAndPermissions\Services\GetAllRoleService;
use App\Http\Modules\RolesAndPermissions\Services\GetByIdRoleService;
use App\Http\Modules\RolesAndPermissions\Services\ListPermissionsGroupedService;
use App\Http\Modules\RolesAndPermissions\Services\UpdateRoleService;
use Illuminate\Http\JsonResponse;

class RoleController extends BaseController
{
    public function __construct(
        protected GetAllRoleService $getAllRoleService,
        protected GetByIdRoleService $getByIdRoleService,
        protected CreateRoleService $createRoleService,
        protected UpdateRoleService $updateRoleService,
    ) {}

    public function getAll(GetAllRoleRequest $request): JsonResponse
    {
        return $this->response($this->getAllRoleService->execute($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getByIdRoleService->execute($id));
    }

    public function store(CreateRoleRequest $request): JsonResponse
    {
        return $this->response($this->createRoleService->execute($request->validated()));
    }

    public function update(UpdateRoleRequest $request, string $id): JsonResponse
    {
        return $this->response($this->updateRoleService->execute($id, $request->validated()));
    }
}
