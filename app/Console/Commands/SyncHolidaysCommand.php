<?php

namespace App\Console\Commands;

use App\Http\Modules\Holidays\Services\SyncHolidaysService;
use Illuminate\Console\Command;

class SyncHolidaysCommand extends Command
{
    protected $signature = 'holidays:sync {years?* : Años a traer (por defecto este y los tres siguientes, los que mira un crédito)}';

    protected $description = 'Trae los festivos de Colombia de la API pública Nager.Date y los guarda';

    public function handle(SyncHolidaysService $syncHolidaysService): int
    {
        $years = $this->argument('years') ?: range((int) now()->year, (int) now()->year + 3);
        $failed = false;

        foreach ($years as $year) {
            $result = $syncHolidaysService->execute((int) $year);
            if ($result->isSuccess()) {
                $this->info($result->getMessage());

                continue;
            }

            $failed = true;
            $this->error($result->getError().': '.$result->getMessage());
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
