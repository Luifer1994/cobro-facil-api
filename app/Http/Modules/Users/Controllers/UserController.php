<?php

namespace App\Http\Modules\Users\Controllers;

use App\Http\Bases\BaseController;
use App\Http\Modules\Users\Requests\CreateUserRequest;
use App\Http\Modules\Users\Requests\GetAllUserRequest;
use App\Http\Modules\Users\Requests\UpdateUserRequest;
use App\Http\Modules\Users\Services\CreateUserService;
use App\Http\Modules\Users\Services\GetAllUserService;
use App\Http\Modules\Users\Services\GetByIdUserService;
use App\Http\Modules\Users\Services\UpdateUserService;
use Illuminate\Http\JsonResponse;

class UserController extends BaseController
{
    public function __construct(
        protected GetAllUserService $getAllUserService,
        protected GetByIdUserService $getByIdUserService,
        protected CreateUserService $createUserService,
        protected UpdateUserService $updateUserService,
    ) {}

    public function getAll(GetAllUserRequest $request): JsonResponse
    {
        return $this->response($this->getAllUserService->execute($request->validated()));
    }

    public function show(string $id): JsonResponse
    {
        return $this->response($this->getByIdUserService->execute($id));
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        return $this->response($this->createUserService->execute($request->validated()));
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        return $this->response($this->updateUserService->execute($id, $request->validated()));
    }
}
