<?php

namespace App\Http\Modules\RolesAndPermissions\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\RolesAndPermissions\Models\Role;
use App\Support\PermissionCatalog;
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
            ->where('name', '!=', PermissionCatalog::ROOT_ROLE)
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string|int $id): ?Role
    {
        return $this->roleModel->newQuery()->with('permissions:id,name,group,label')->where('name', '!=', PermissionCatalog::ROOT_ROLE)->find($id);
    }

    /** Un rol que se le puede dar a un usuario: el de root no (no existe para nadie más). */
    public function findAssignableOrFail(string|int $id): Role
    {
        return $this->roleModel->newQuery()->where('name', '!=', PermissionCatalog::ROOT_ROLE)->findOrFail($id);
    }
}
