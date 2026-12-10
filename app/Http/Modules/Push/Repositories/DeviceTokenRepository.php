<?php

namespace App\Http\Modules\Push\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Push\Models\DeviceToken;

class DeviceTokenRepository extends BaseRepository
{
    public function __construct(protected DeviceToken $deviceToken)
    {
        parent::__construct($deviceToken);
    }

    /** Guarda el token del celular para esa cuenta; si era de otra (cambió de sesión), pasa a esta. */
    public function register(string $userId, string $token, ?string $platform): DeviceToken
    {
        return $this->deviceToken->newQuery()->updateOrCreate(
            ['token' => $token],
            ['user_id' => $userId, 'platform' => $platform, 'last_seen_at' => now()],
        );
    }

    public function removeFor(string $userId, string $token): void
    {
        $this->deviceToken->newQuery()->where('user_id', $userId)->where('token', $token)->delete();
    }

    /**
     * @param  array<int, string>  $userIds
     * @return array<int, string>
     */
    public function tokensFor(array $userIds): array
    {
        return $this->deviceToken->newQuery()->whereIn('user_id', $userIds)->pluck('token')->unique()->values()->all();
    }

    /** @param  array<int, string>  $tokens  Los que Firebase dice que ya no existen. */
    public function forget(array $tokens): void
    {
        if ($tokens !== []) {
            $this->deviceToken->newQuery()->whereIn('token', $tokens)->delete();
        }
    }
}
