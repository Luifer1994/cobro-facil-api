<?php

namespace App\Http\Modules\Clients\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Clients\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ClientRepository extends BaseRepository
{
    public function __construct(protected Client $client)
    {
        parent::__construct($client);
    }

    public function getAll(int $limit, ?string $search, ?bool $blocked): LengthAwarePaginator
    {
        return $this->client->newQuery()
            ->when($blocked !== null, fn ($query) => $query->where('is_blocked', $blocked))
            ->when($search, function ($query) use ($search) {
                $digits = preg_replace('/\D/', '', $search);
                $query->where(function ($inner) use ($search, $digits) {
                    $inner->where('name', 'ilike', "%{$search}%");
                    if ($digits !== '') {
                        $inner->orWhere('document_number', 'like', "%{$digits}%")->orWhere('phone', 'like', "%{$digits}%");
                    }
                });
            })
            ->orderBy('name')
            ->paginate($limit);
    }

    public function getById(string $id): ?Client
    {
        return $this->client->newQuery()->with('creator:id,name')->where('id', $id)->first();
    }

    public function getByDocument(string $documentNumber): ?Client
    {
        return $this->client->newQuery()->with('creator:id,name')->where('document_number', $documentNumber)->first();
    }

    /** Guarda la casa solo si el cliente no tiene pin (si dos la marcan a la vez, gana la primera). Pasa por el modelo. */
    public function saveLocationIfMissing(string $id, array $location): bool
    {
        return DB::transaction(function () use ($id, $location) {
            $client = $this->client->newQuery()->where('id', $id)->whereNull('latitude')->lockForUpdate()->first();

            return $client ? $client->update($location) : false;
        });
    }
}
