<?php

namespace App\Http\Modules\Users\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Http\Modules\Users\Resources\UserResource;
use App\Support\Result;

class GetAllUserService extends BaseService
{
    public function __construct(private UserRepository $userRepository) {}

    public function execute(array $data): Result
    {
        try {
            $users = $this->userRepository->getAll(
                (int) ($data['limit'] ?? 10),
                $data['search'] ?? null,
                isset($data['role_id']) ? (int) $data['role_id'] : null,
                isset($data['active']) ? (bool) $data['active'] : null,
            );
            $users->setCollection(
                $users->getCollection()->map(fn ($user) => (new UserResource($user))->resolve())
            );

            return Result::success(data: $users, message: self::MESSAGE_GETS_SUCCESS);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }
}
