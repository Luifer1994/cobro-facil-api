<?php

namespace App\Http\Modules\RolesAndPermissions\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\RolesAndPermissions\Services\ListPermissionsGroupedService;
use Illuminate\Http\JsonResponse;

class PermissionController extends BaseController
{
    public function __construct(protected ListPermissionsGroupedService $listPermissionsGroupedService) {}

    public function getAll(): JsonResponse
    {
        return $this->response($this->listPermissionsGroupedService->execute());
    }
}
