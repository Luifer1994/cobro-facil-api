<?php

namespace App\Http\Modules\RolesAndPermissions\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\RolesAndPermissions\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

class PermissionRepository extends BaseRepository
{
    public function __construct(protected Permission $permissionModel)
    {
        parent::__construct($permissionModel);
    }

    public function allOrdered(): Collection
    {
        return $this->permissionModel->newQuery()->orderBy('group')->orderBy('name')->get();
    }

    public function getByIds(array $ids): Collection
    {
        return $this->permissionModel->newQuery()->whereIn('id', $ids)->get();
    }

    public function getByGuard(string $guard = 'api'): Collection
    {
        return $this->permissionModel->newQuery()->where('guard_name', $guard)->get();
    }

    /** @return list<string> */
    public function namesByGuard(string $guard = 'api'): array
    {
        return $this->permissionModel->newQuery()->where('guard_name', $guard)->pluck('name')->all();
    }

    public function getByNames(array $names, string $guard = 'api'): Collection
    {
        return $this->permissionModel->newQuery()->where('guard_name', $guard)->whereIn('name', $names)->get();
    }
}
