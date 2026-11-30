<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Procesa la cola 'database' (diplomas, correos de resultado) en ráfagas en
// vez de un worker permanente: encaja con el cron de Plesk, que solo puede
// disparar `schedule:run` cada minuto (ver DEPLOY-PLESK.md). Sin esto, nada
// en el proyecto procesa jamás lo encolado en la tabla `jobs`.
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();
