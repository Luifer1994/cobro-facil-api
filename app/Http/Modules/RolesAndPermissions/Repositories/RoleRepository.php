<?php

namespace App\Http\Modules\RolesAndPermissions\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\RolesAndPermissions\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RoleRepository extends BaseRepository
{
    public function __construct(protected Role $roleModel)
    {
        parent::__construct($roleModel);
    }

    public function getAll(int $limit, ?string $search): LengthAwarePaginator
    {
        return $this->roleModel->newQuery()
            ->with('permissions:id,name,group,label')
            ->when($search, fn ($query) => $query->where('name', 'ilike', "%{$search}%"))
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string|int $id): ?Role
    {
        return $this->roleModel->newQuery()->with('permissions:id,name,group,label')->find($id);
    }
}
