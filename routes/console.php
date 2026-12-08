<?php

use App\Actions\CalculateIndicators;
use App\Actions\TriggerAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Minishlink\WebPush\VAPID;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('webpush:keys', function () {
    $keys = VAPID::createVapidKeys();
    $this->line("VAPID_PUBLIC_KEY={$keys['publicKey']}");
    $this->line("VAPID_PRIVATE_KEY={$keys['privateKey']}");
})->purpose('Generate the keys for push notifications (copy them to .env, only once)');

Artisan::command('alerts:trigger', function (TriggerAlerts $triggerAlerts) {
    app()->setLocale('es');
    $this->info("{$triggerAlerts->handle()} alerts triggered.");
})->purpose('Trigger the alerts that are due');

Artisan::command('indicators:calculate {month? : YYYY-MM}', function (CalculateIndicators $calculateIndicators) {
    app()->setLocale('es');
    $month = $this->argument('month');
    // Sin mes: el de ayer, para cerrar bien el mes anterior el día 1.
    $calculateIndicators->handle($month ? CarbonImmutable::createFromFormat('!Y-m', $month) : CarbonImmutable::yesterday());
    $this->info('Indicators calculated.');
})->purpose('Calculate the monthly indicators');

Schedule::command('indicators:calculate')->dailyAt('05:00');
Schedule::command('alerts:trigger')->dailyAt('11:00');
// Envía los correos en cola sin necesitar un worker permanente.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
