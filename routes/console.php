<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('monitoreo:limpiar')->dailyAt('03:00')->timezone('America/Lima')->withoutOverlapping();
Schedule::command('monitoreo:snapshot-negocio')->everyMinute()->withoutOverlapping();
Schedule::command('soporte:medir-sla')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('seguimiento:vencimientos')->dailyAt('07:00')->timezone('America/Lima')->withoutOverlapping();
Schedule::command('seguimiento:mantener-reportes')->everyTenMinutes()->withoutOverlapping();
Schedule::command('almacenamiento:limpiar-pendientes')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
