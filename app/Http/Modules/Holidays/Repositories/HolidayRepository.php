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

    public function getByYear(int $year): Collection
    {
        return $this->holiday->newQuery()
            ->where('country', Holiday::COUNTRY)
            ->where('year', $year)
            ->orderBy('date')
            ->get();
    }

    /** Reemplaza los festivos del año por los recibidos: `[['date' => 'Y-m-d', 'name' => ...], ...]`. */
    public function replaceYear(int $year, array $holidays): void
    {
        DB::connection('central')->transaction(function () use ($year, $holidays) {
            $this->holiday->newQuery()->where('country', Holiday::COUNTRY)->where('year', $year)->delete();
            foreach ($holidays as $holiday) {
                $this->holiday->newQuery()->create([
                    'country' => Holiday::COUNTRY,
                    'year' => $year,
                    'date' => $holiday['date'],
                    'name' => $holiday['name'],
                ]);
            }
        });
    }
}
