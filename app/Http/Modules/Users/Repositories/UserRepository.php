<?php

namespace App\Http\Modules\Users\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository extends BaseRepository
{
    public function __construct(protected User $userModel)
    {
        parent::__construct($userModel);
    }

    public function getByEmail(string $email): ?User
    {
        return $this->userModel->newQuery()->where('email', mb_strtolower($email))->first();
    }

    public function getAll(int $limit, ?string $search, ?int $roleId = null, ?bool $active = null): LengthAwarePaginator
    {
        return $this->userModel->newQuery()
            ->with('roles:id,name')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->when($roleId, fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('id', $roleId)))
            ->when($active !== null, fn ($query) => $query->where('is_active', $active))
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string $id): ?User
    {
        return $this->userModel->newQuery()->with('roles:id,name')->where('id', $id)->first();
    }
}
