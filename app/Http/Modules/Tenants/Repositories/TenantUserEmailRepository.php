<?php

namespace App\Http\Modules\Tenants\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Tenants\Models\TenantUserEmail;
use Illuminate\Database\Eloquent\Collection;

class TenantUserEmailRepository extends BaseRepository
{
    public function __construct(protected TenantUserEmail $tenantUserEmail)
    {
        parent::__construct($tenantUserEmail);
    }

    public function activeByEmail(string $email): Collection
    {
        return $this->tenantUserEmail->newQuery()
            ->with('tenant')
            ->where('email', mb_strtolower($email))
            ->where('is_active', true)
            ->whereHas('tenant', fn ($query) => $query->where('is_active', true))
            ->get();
    }

    public function sync(string $tenantId, string $email, bool $isActive = true, ?string $previousEmail = null): TenantUserEmail
    {
        $email = mb_strtolower($email);

        if ($previousEmail && $previousEmail !== $email) {
            $this->tenantUserEmail->newQuery()
                ->where('tenant_id', $tenantId)
                ->where('email', mb_strtolower($previousEmail))
                ->delete();
        }

        return $this->tenantUserEmail->newQuery()->updateOrCreate(
            ['tenant_id' => $tenantId, 'email' => $email],
            ['is_active' => $isActive]
        );
    }
}
