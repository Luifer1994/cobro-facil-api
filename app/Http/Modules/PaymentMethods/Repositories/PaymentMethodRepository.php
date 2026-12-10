<?php

namespace App\Http\Modules\PaymentMethods\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\PaymentMethods\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;

class PaymentMethodRepository extends BaseRepository
{
    public function __construct(protected PaymentMethod $paymentMethod)
    {
        parent::__construct($paymentMethod);
    }

    /** Son pocos: sin paginar. El efectivo va primero. */
    public function getAll(?bool $active = null): Collection
    {
        return $this->paymentMethod->newQuery()
            ->when($active !== null, fn ($query) => $query->where('is_active', $active))
            ->orderBy('sort')
            ->orderBy('name')
            ->get();
    }

    public function getById(string $id): ?PaymentMethod
    {
        return $this->paymentMethod->newQuery()->where('id', $id)->first();
    }

    public function ensureCash(): PaymentMethod
    {
        return $this->paymentMethod->newQuery()->firstOrCreate(
            ['type' => PaymentMethod::CASH],
            ['name' => PaymentMethod::TYPES[PaymentMethod::CASH], 'sort' => 0, 'is_active' => true]
        );
    }

    public function nextSort(): int
    {
        return (int) $this->paymentMethod->newQuery()->max('sort') + 1;
    }
}
