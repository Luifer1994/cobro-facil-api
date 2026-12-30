<?php

namespace App\Http\Modules\Holidays\Repositories;

use App\Http\Bases\BaseRepository;
use App\Http\Modules\Holidays\Models\Holiday;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class HolidayRepository extends BaseRepository
{
    public function __construct(protected Holiday $holiday)
    {
        parent::__construct($holiday);
    }

    public function getByYear(int $year, string $country): Collection
    {
        return $this->holiday->newQuery()
            ->where('country', $country)
            ->where('year', $year)
            ->orderBy('date')
            ->get();
    }

    /** Reemplaza los festivos de ese país en el año por los recibidos: `[['date' => 'Y-m-d', 'name' => ...], ...]`. */
    public function replaceYear(int $year, string $country, array $holidays): void
    {
        DB::connection('central')->transaction(function () use ($year, $country, $holidays) {
            $this->holiday->newQuery()->where('country', $country)->where('year', $year)->delete();
            foreach ($holidays as $holiday) {
                $this->holiday->newQuery()->create([
                    'country' => $country,
                    'year' => $year,
                    'date' => $holiday['date'],
                    'name' => $holiday['name'],
                ]);
            }
        });
    }
}
