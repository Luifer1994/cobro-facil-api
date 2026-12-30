<?php

namespace App\Http\Modules\Auth\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Auth\Support\SessionPresenter;
use App\Http\Modules\Users\Repositories\UserRepository;
use App\Support\Country;
use App\Support\Result;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\JWTGuard;

class LoginService extends BaseService
{
    public function __construct(
        private UserRepository $userRepository,
        private SessionPresenter $sessionPresenter,
    ) {}

    public function execute(array $data): Result
    {
        try {
            $user = $this->userRepository->getByLogin($data['login']);

            if (! $user || ! Hash::check($data['password'], $user->password)) {
                return Result::failure(error: 'Credenciales incorrectas');
            }

            if (! $user->is_active) {
                return Result::failure(error: 'Usuario inactivo');
            }

            if (tenancy()->initialized && tenancy()->tenant && ! tenancy()->tenant->is_active) {
                return Result::failure(error: 'Este negocio no está activo');
            }

            // Una app de antes de los países mostraría los centavos como pesos enteros: mejor que se actualice.
            if (Country::current()->code !== Country::DEFAULT && empty($data['supports_countries'])) {
                return Result::failure(error: 'Hay una versión nueva de la app. Ciérrala por completo, ábrela con internet y vuelve a entrar.', code: 426);
            }

            /** @var JWTGuard $guard */
            $guard = auth();
            $token = $guard->login($user);

            return Result::success(message: 'Inicio de sesión exitoso', data: [
                'token' => $token,
                'user' => $this->sessionPresenter->user($user),
                'tenant' => $this->sessionPresenter->tenant(),
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'Error al intentar iniciar sesión', message: $th->getMessage());
        }
    }
}
