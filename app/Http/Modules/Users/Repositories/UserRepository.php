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

    public function getAll(int $limit, ?string $search): LengthAwarePaginator
    {
        return $this->userModel->newQuery()
            ->with('roles:id,name')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string $id): ?User
    {
        return $this->userModel->newQuery()->with('roles:id,name')->where('id', $id)->first();
    }
}
