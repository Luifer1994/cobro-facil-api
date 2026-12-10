<?php

namespace App\Http\Modules\PaymentMethods\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PaymentMethodRepository extends BaseRepository
{
    public function __construct(protected PaymentMethod $paymentMethod)
    {
        parent::__construct($paymentMethod);
    }

    /** Los del sistema (el efectivo) van primero. */
    public function getAll(int $limit, ?string $search, ?bool $active = null): LengthAwarePaginator
    {
        return $this->paymentMethod->newQuery()
            ->when($search, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('account_number', 'ilike', "%{$search}%")
                ->orWhere('account_holder', 'ilike', "%{$search}%")))
            ->when($active !== null, fn ($query) => $query->where('is_active', $active))
            ->orderByDesc('is_system')
            ->orderBy('sort')
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string $id): ?PaymentMethod
    {
        return $this->paymentMethod->newQuery()->where('id', $id)->first();
    }

    /** Medios activos para elegir al entregar o cobrar, en el orden del negocio. */
    public function getActive(): Collection
    {
        return $this->paymentMethod->newQuery()
            ->select(['id', 'name', 'is_system', 'logo_url'])
            ->where('is_active', true)
            ->orderBy('sort')
            ->get();
    }

    public function ensureCash(): PaymentMethod
    {
        return $this->paymentMethod->newQuery()->firstOrCreate(
            ['is_system' => true, 'name' => PaymentMethod::CASH_NAME],
            ['sort' => 0, 'is_active' => true]
        );
    }

    public function nextSort(): int
    {
        return (int) $this->paymentMethod->newQuery()->max('sort') + 1;
    }
}
