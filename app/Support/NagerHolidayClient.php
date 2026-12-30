<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/** Festivos oficiales de un país desde la API pública Nager.Date (https://date.nager.at), gratis y sin llave. */
class NagerHolidayClient
{
    private const URL = 'https://date.nager.at/api/v3/PublicHolidays/%d/%s';

    /** @return array<int, array{date: string, name: string}> Un festivo por fecha, en orden: solo los de todo el país. */
    public function fetch(int $year, string $country): array
    {
        $response = Http::timeout(15)->retry(2, 500)->acceptJson()->get(sprintf(self::URL, $year, $country));
        $response->throw();

        $holidays = collect($response->json())
            // Fuera los de una sola región y los que solo son del banco, del colegio o conmemorativos.
            ->filter(fn (array $holiday) => ($holiday['global'] ?? true) && in_array('Public', $holiday['types'] ?? ['Public'], true))
            ->map(fn (array $holiday) => ['date' => $holiday['date'], 'name' => $holiday['localName'] ?? $holiday['name']])
            ->values()
            ->all();

        return $holidays === [] ? [] : HolidayFixes::apply($country, $year, $holidays);
    }
}
