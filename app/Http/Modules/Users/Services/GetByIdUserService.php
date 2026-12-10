<?php

namespace App\Http\Modules\Users\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Http\Modules\Users\Resources\UserResource;
use App\Support\Result;

class GetByIdUserService extends BaseService
{
    public function __construct(private UserRepository $userRepository) {}

    public function execute(string $id): Result
    {
        try {
            $user = $this->userRepository->getById($id);
            if (! $user) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            return Result::success(message: self::MESSAGE_GET_SUCCESS, data: (new UserResource($user))->resolve());
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GET_FAILURE, message: $th->getMessage());
        }
    }
}
