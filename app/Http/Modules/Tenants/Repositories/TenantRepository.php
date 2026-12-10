<?php

namespace App\Http\Modules\Tenants\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Tenants\Models\Tenant;

class TenantRepository extends BaseRepository
{
    public function __construct(protected Tenant $tenantModel)
    {
        parent::__construct($tenantModel);
    }

    public function slugExists(string $slug): bool
    {
        return $this->tenantModel->newQuery()->where('slug', $slug)->exists();
    }

    public function findBySlug(string $slug): ?Tenant
    {
        return $this->tenantModel->newQuery()->where('slug', $slug)->first();
    }
}
