<?php

namespace App\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cambio de monedas del día desde la API pública currency-api (https://github.com/fawazahmed0/exchange-api): gratis, sin llave
 * y de dominio público (CC0). Sale en dos servidores: si el primero no responde se usa el segundo.
 */
class ExchangeRateClient
{
    private const URLS = [
        'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/%s.min.json',
        'https://latest.currency-api.pages.dev/v1/currencies/%s.min.json',
    ];

    /**
     * @param  string[]  $currencies
     * @return array{date: string, rates: array<string, float>} Cuánto vale 1 `$base` en cada moneda; la que no venga queda por fuera.
     */
    public function fetch(string $base, array $currencies): array
    {
        $key = strtolower($base);
        $body = $this->firstAnswer($key)->json();
        $rates = [];
        foreach ($currencies as $currency) {
            $rate = $body[$key][strtolower($currency)] ?? null;
            if (is_numeric($rate) && $rate > 0) {
                $rates[$currency] = (float) $rate;
            }
        }

        return ['date' => $body['date'], 'rates' => $rates];
    }

    private function firstAnswer(string $key): Response
    {
        $error = null;
        foreach (self::URLS as $url) {
            try {
                $response = Http::timeout(15)->retry(2, 500)->acceptJson()->get(sprintf($url, $key))->throw();
                if (is_array($response->json($key)) && is_string($response->json('date'))) {
                    return $response;
                }
                $error = new \RuntimeException('El cambio de monedas llegó en otro formato.');
            } catch (\Throwable $th) {
                $error = $th;
            }
        }

        throw $error;
    }
}
