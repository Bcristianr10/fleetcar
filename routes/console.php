<?php

use App\Actions\TriggerAlerts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('alerts:trigger', function (TriggerAlerts $triggerAlerts) {
    app()->setLocale('es');
    $this->info("{$triggerAlerts->handle()} alerts triggered.");
})->purpose('Trigger the alerts that are due');

Schedule::command('alerts:trigger')->dailyAt('11:00');
// Envía los correos en cola sin necesitar un worker permanente.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
