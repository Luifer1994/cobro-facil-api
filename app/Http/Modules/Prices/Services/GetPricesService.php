<?php

namespace App\Http\Modules\Prices\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Prices\Repositories\ExchangeRateRepository;
use App\Support\Country;
use App\Support\Result;

/** El precio de Cobro Fácil en la moneda de cada país, aproximado. El que se cobra es el de `base`. */
class GetPricesService extends BaseService
{
    public function __construct(private ExchangeRateRepository $exchangeRateRepository) {}

    public function execute(): Result
    {
        try {
            $base = ['amount' => config('pricing.amount'), 'currency' => config('pricing.currency')];
            $rates = $this->exchangeRateRepository->getByBase($base['currency']);

            $countries = [];
            foreach (Country::codes() as $code) {
                $country = Country::of($code);
                if ($country->currency === $base['currency']) {
                    $countries[$code] = $base;
                } elseif ($rate = $rates->get($country->currency)) {
                    $countries[$code] = ['amount' => $this->convert($base['amount'] * $rate->rate, $country), 'currency' => $country->currency];
                }
            }

            return Result::success(message: self::MESSAGE_GETS_SUCCESS, data: [
                'base' => $base,
                'updated_at' => $rates->max('date')?->format('Y-m-d'),
                'countries' => $countries,
            ]);
        } catch (\Throwable $th) {
            return Result::failure(error: self::MESSAGE_GETS_FAILURE, message: $th->getMessage());
        }
    }

    /** A la unidad más pequeña de la moneda del país, con pocas cifras: es un aproximado y así no cambia por centavos cada día. */
    private function convert(float $value, Country $country): int
    {
        $minor = $value * 10 ** $country->money()['decimals'];
        $digits = (int) floor(log10($minor)) + 1;

        return (int) round($minor, min(0, config('pricing.significant_digits') - $digits));
    }
}
