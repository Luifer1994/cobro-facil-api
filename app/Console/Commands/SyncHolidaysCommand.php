<?php

namespace App\Console\Commands;

use App\Http\Modules\Holidays\Repositories\HolidayRepository;
use App\Http\Modules\Holidays\Services\SyncHolidaysService;
use App\Support\Country;
use Illuminate\Console\Command;

class SyncHolidaysCommand extends Command
{
    protected $signature = 'holidays:sync {years?* : Años a traer (por defecto este y los tres siguientes, los que mira un crédito)}
        {--country=* : Códigos de país (por defecto todos)}
        {--missing : solo los que aún no están guardados}';

    protected $description = 'Trae los festivos de cada país de la API pública Nager.Date y los guarda';

    public function handle(SyncHolidaysService $syncHolidaysService, HolidayRepository $holidayRepository): int
    {
        $years = $this->argument('years') ?: range((int) now()->year, (int) now()->year + 3);
        $countries = array_map('mb_strtoupper', $this->option('country')) ?: Country::codes();
        $failed = false;

        foreach ($countries as $country) {
            foreach ($years as $year) {
                if ($this->option('missing') && $holidayRepository->getByYear((int) $year, $country)->isNotEmpty()) {
                    continue;
                }
                $result = $syncHolidaysService->execute((int) $year, $country);
                if ($result->isSuccess()) {
                    $this->info($result->getMessage());

                    continue;
                }

                // Si un país falla se sigue con los demás: los suyos guardados no se tocan.
                $failed = true;
                $this->error($result->getError().': '.$result->getMessage());
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
