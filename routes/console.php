<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Un festivo nuevo por ley entra solo en la siguiente pasada.
Schedule::command('holidays:sync')->monthlyOn(1, '03:00');
