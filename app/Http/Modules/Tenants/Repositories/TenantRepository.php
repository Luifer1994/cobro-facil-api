<?php

namespace App\Http\Modules\Tenants\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Tenants\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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

    public function getAll(int $limit, ?string $search, ?bool $active): LengthAwarePaginator
    {
        return $this->tenantModel->newQuery()
            ->withCount(['userLogins as users_count' => fn ($query) => $query->where('is_active', true)])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'ilike', "%{$search}%")
                        ->orWhere('slug', 'ilike', "%{$search}%")
                        ->orWhere('document_number', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->when($active !== null, fn ($query) => $query->where('is_active', $active))
            ->orderByDesc('created_at')
            ->paginate($limit);
    }

    public function getById(string $id): ?Tenant
    {
        return $this->tenantModel->newQuery()
            ->withCount(['userLogins as users_count' => fn ($query) => $query->where('is_active', true)])
            ->where('id', $id)
            ->first();
    }
}
