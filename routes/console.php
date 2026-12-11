<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Un festivo nuevo por ley entra solo en la siguiente pasada.
Schedule::command('holidays:sync')->monthlyOn(1, '03:00');

// Las cuotas se vencen solas: cada madrugada (hora de Colombia) se recalcula el puntaje de los clientes.
Schedule::command('clients:score')->dailyAt('02:30')->timezone('America/Bogota');
