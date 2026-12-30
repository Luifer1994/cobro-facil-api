<?php

namespace App\Console\Commands;

use App\Http\Modules\Prices\Services\SyncExchangeRatesService;
use Illuminate\Console\Command;

class SyncExchangeRatesCommand extends Command
{
    protected $signature = 'prices:sync';

    protected $description = 'Trae el cambio del día para mostrar el precio en la moneda de cada país';

    public function handle(SyncExchangeRatesService $syncExchangeRatesService): int
    {
        $result = $syncExchangeRatesService->execute();
        if ($result->isSuccess()) {
            $this->info($result->getMessage());

            return self::SUCCESS;
        }

        $this->error($result->getError().': '.$result->getMessage());

        return self::FAILURE;
    }
}
