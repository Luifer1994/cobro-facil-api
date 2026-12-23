<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Un festivo nuevo por ley entra solo en la siguiente pasada. Cada semana: el 1 de enero ya tiene que estar el año nuevo.
Schedule::command('holidays:sync')->weeklyOn(0, '03:00');

// Las cuotas se vencen solas: cada madrugada (hora de Colombia) se recalcula el puntaje de los clientes.
Schedule::command('clients:score')->dailyAt('02:30')->timezone('America/Bogota');
