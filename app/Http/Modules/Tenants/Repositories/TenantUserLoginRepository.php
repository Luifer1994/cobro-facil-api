<?php

namespace App\Http\Modules\Tenants\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Tenants\Models\TenantUserLogin;
use App\Support\LoginIdentifier;
use Illuminate\Database\Eloquent\Collection;

class TenantUserLoginRepository extends BaseRepository
{
    public function __construct(protected TenantUserLogin $tenantUserLogin)
    {
        parent::__construct($tenantUserLogin);
    }

    /** Negocios activos donde ese celular o correo tiene un usuario activo. */
    public function activeByLogin(string $login): Collection
    {
        [$column, $values] = LoginIdentifier::parse($login);

        return $this->tenantUserLogin->newQuery()
            ->with('tenant')
            ->whereIn($column, $values)
            ->where('is_active', true)
            ->whereHas('tenant', fn ($query) => $query->where('is_active', true))
            ->get();
    }

    public function sync(string $tenantId, string $userId, ?string $email, ?string $phone, bool $isActive = true): TenantUserLogin
    {
        $email = $email ? mb_strtolower($email) : null;

        // Filas de antes de guardar el usuario: solo tenían el correo.
        if ($email) {
            $this->tenantUserLogin->newQuery()
                ->where('tenant_id', $tenantId)
                ->whereNull('user_id')
                ->where('email', $email)
                ->delete();
        }

        return $this->tenantUserLogin->newQuery()->updateOrCreate(
            ['tenant_id' => $tenantId, 'user_id' => $userId],
            ['email' => $email, 'phone' => $phone, 'is_active' => $isActive]
        );
    }
}
