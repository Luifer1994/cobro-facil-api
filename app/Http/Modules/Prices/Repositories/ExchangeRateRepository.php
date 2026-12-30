<?php

namespace App\Http\Modules\Prices\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Prices\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ExchangeRateRepository extends BaseRepository
{
    public function __construct(protected ExchangeRate $exchangeRate)
    {
        parent::__construct($exchangeRate);
    }

    /** @return Collection<string, ExchangeRate> Los cambios guardados, por moneda. */
    public function getByBase(string $base): Collection
    {
        return $this->exchangeRate->newQuery()->where('base', $base)->get()->keyBy('currency');
    }

    /** Guarda el cambio de cada moneda. Las que no vengan se quedan con el que tenían. @param array<string, float> $rates */
    public function saveRates(string $base, string $date, array $rates): void
    {
        DB::connection('central')->transaction(function () use ($base, $date, $rates) {
            foreach ($rates as $currency => $rate) {
                $this->updateOrCreate(['base' => $base, 'currency' => $currency], ['rate' => $rate, 'date' => $date]);
            }
        });
    }
}
