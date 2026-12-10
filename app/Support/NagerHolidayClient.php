<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/** Festivos oficiales de un país desde la API pública Nager.Date (https://date.nager.at), sin llave. */
class NagerHolidayClient
{
    private const URL = 'https://date.nager.at/api/v3/PublicHolidays/%d/%s';

    /** @return array<int, array{date: string, name: string}> Un festivo por fecha, en orden. */
    public function fetch(int $year, string $country): array
    {
        $response = Http::timeout(10)->retry(2, 500)->acceptJson()->get(sprintf(self::URL, $year, $country));
        $response->throw();

        return collect($response->json())
            ->unique('date')
            ->sortBy('date')
            ->map(fn (array $holiday) => ['date' => $holiday['date'], 'name' => $holiday['localName'] ?? $holiday['name']])
            ->values()
            ->all();
    }
}
