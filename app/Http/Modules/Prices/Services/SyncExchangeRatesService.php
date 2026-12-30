<?php

namespace App\Http\Modules\Prices\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Prices\Models\ExchangeRate;
use App\Http\Modules\Prices\Repositories\ExchangeRateRepository;
use App\Support\Country;
use App\Support\ExchangeRateClient;
use App\Support\Result;
use Carbon\CarbonImmutable;

/** Trae el cambio del día de la moneda del precio a la de cada país. Lo que falle o llegue raro no toca lo guardado. */
class SyncExchangeRatesService extends BaseService
{
    public function __construct(
        private ExchangeRateRepository $exchangeRateRepository,
        private ExchangeRateClient $exchangeRateClient,
    ) {}

    public function execute(): Result
    {
        try {
            $base = config('pricing.currency');
            $currencies = $this->currencies($base);
            ['date' => $date, 'rates' => $rates] = $this->exchangeRateClient->fetch($base, $currencies);

            $saved = $this->exchangeRateRepository->getByBase($base);
            $good = array_filter($rates, fn (float $rate, string $currency) => $this->isBelievable($rate, $saved->get($currency), $date), ARRAY_FILTER_USE_BOTH);
            $this->exchangeRateRepository->saveRates($base, $date, $good);

            $missing = array_values(array_diff($currencies, array_keys($good)));

            return $missing === []
                ? Result::success(message: count($good)." monedas al día ({$date})", data: $good)
                : Result::failure(error: 'Monedas que se quedaron con el cambio anterior', message: implode(', ', $missing));
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos traer el cambio de monedas', message: $th->getMessage());
        }
    }

    /** La moneda de cada país, sin repetir y sin la del precio. @return string[] */
    private function currencies(string $base): array
    {
        $all = array_map(fn (string $code) => Country::of($code)->currency, Country::codes());

        return array_values(array_diff(array_unique($all), [$base]));
    }

    private function isBelievable(float $rate, ?ExchangeRate $saved, string $date): bool
    {
        if (! $saved || $saved->date->diffInDays(CarbonImmutable::parse($date)) > config('pricing.trust_days')) {
            return true;
        }

        return max($rate / $saved->rate, $saved->rate / $rate) <= config('pricing.max_jump');
    }
}
