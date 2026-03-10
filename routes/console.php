<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Atualiza rendimentos dos investimentos diariamente às 8h e 12h
Schedule::command('investments:update-yields')->twiceDaily(8, 12)->timezone('America/Manaus');

// Gera transações recorrentes diariamente à 1h da manhã
Schedule::command('app:generate-recurring-transactions')->dailyAt('01:00')->timezone('America/Manaus');
