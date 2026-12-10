<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Auth\Support\SessionPresenter;
use App\Http\Modules\Users\Models\User;
use App\Support\Result;

class GetSessionService extends BaseService
{
    public function __construct(private SessionPresenter $sessionPresenter) {}

    public function execute(): Result
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user || ! $user->is_active) {
            return Result::failure(error: 'Tu usuario ya no tiene acceso', code: 401);
        }

        return Result::success(message: 'Sesión al día', data: [
            'user' => $this->sessionPresenter->user($user),
            'tenant' => $this->sessionPresenter->tenant(),
        ]);
    }
}
