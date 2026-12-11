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

    private const RELATIONS = ['owner:id,name', 'users:id,name'];

    /** Los del sistema (el efectivo) van primero. `kind`: business · personal (cuentas de personas). */
    public function getAll(int $limit, ?string $search, ?bool $active = null, ?string $kind = null): LengthAwarePaginator
    {
        return $this->paymentMethod->newQuery()->with(self::RELATIONS)
            ->when($kind === 'business', fn ($query) => $query->whereNull('owner_id'))
            ->when($kind === 'personal', fn ($query) => $query->whereNotNull('owner_id'))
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
        return $this->paymentMethod->newQuery()->with(self::RELATIONS)->where('id', $id)->first();
    }

    /** Las cuentas personales de un usuario. */
    public function ownedBy(string $userId): Collection
    {
        return $this->paymentMethod->newQuery()->with(self::RELATIONS)->where('owner_id', $userId)->orderBy('name')->get();
    }

    public function syncUsers(PaymentMethod $method, array $userIds): void
    {
        $method->users()->sync($userIds);
    }

    /**
     * ¿Puede `userId` usar el medio? Para cobrar (`collect`): el efectivo, sus cuentas personales y los del negocio que
     * no tengan personas asignadas o que lo tengan a él. Para prestar o gastar (`spend`): solo lo que tiene en sus manos
     * (efectivo y sus cuentas); quien maneja la plata del negocio (`$business`) también las cuentas del negocio.
     */
    public function usableBy(string $methodId, string $userId, string $purpose, bool $business = false): bool
    {
        $method = $this->paymentMethod->newQuery()->with('users:id')->where('id', $methodId)->where('is_active', true)->first();

        return $method !== null && $this->allows($method, $userId, $purpose, $business);
    }

    /** Los medios activos que `userId` puede usar para cobrar o para prestar y gastar (ver usableBy), en orden. */
    public function usableFor(string $userId, string $purpose, bool $business = false): Collection
    {
        return $this->paymentMethod->newQuery()->with('users:id')->where('is_active', true)->orderByDesc('is_system')->orderBy('sort')->get()
            ->filter(fn (PaymentMethod $method) => $this->allows($method, $userId, $purpose, $business))->values();
    }

    private function allows(PaymentMethod $method, string $userId, string $purpose, bool $business): bool
    {
        if ($method->is_system || (string) $method->owner_id === $userId) {
            return true;
        }
        if ($method->owner_id) {
            return false;
        }

        return $purpose === 'collect'
            ? $method->users->isEmpty() || $method->users->contains('id', $userId)
            : $business;
    }

    /** Medios activos para elegir al entregar o cobrar, en el orden del negocio. */
    public function getActive(): Collection
    {
        return $this->paymentMethod->newQuery()
            ->select(['id', 'name', 'is_system', 'owner_id', 'logo_url'])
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
