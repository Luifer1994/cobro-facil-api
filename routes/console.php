<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Los festivos de todos los países. Uno nuevo por ley entra solo en la siguiente pasada. Cada semana: el 1 de enero ya tiene que estar el año nuevo.
Schedule::command('holidays:sync')->weeklyOn(0, '03:00');

// El precio en la moneda de cada país. Dos veces al día por si una falla; si fallan las dos queda el último cambio bueno.
Schedule::command('prices:sync')->twiceDaily(4, 16);

// Las cuotas se vencen solas: cada madrugada se recalcula el puntaje de los clientes. A las 09:30 UTC ya empezó el día
// en todos los países, de Tijuana (1:30 a. m.) a Brasil.
Schedule::command('clients:score')->dailyAt('09:30');
