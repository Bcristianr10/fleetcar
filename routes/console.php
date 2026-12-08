<?php

use App\Actions\CalculateIndicators;
use App\Actions\TriggerAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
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

Artisan::command('backup:run {--keep=14 : Copias de la base que se conservan}', function () {
    $folder = storage_path('app/backups');
    File::ensureDirectoryExists("{$folder}/database");

    // VACUUM INTO deja una copia consistente aunque la app esté en uso.
    $target = "{$folder}/database/".now()->format('Y-m-d_His').'.sqlite';
    DB::statement('VACUUM INTO '.DB::getPdo()->quote($target));

    // Fotos, firmas y adjuntos no cambian: solo se copian los nuevos.
    $copied = 0;

    foreach (Storage::disk('local')->allFiles() as $file) {
        $copy = "{$folder}/files/{$file}";

        if (! File::exists($copy)) {
            File::ensureDirectoryExists(dirname($copy));
            File::copy(Storage::disk('local')->path($file), $copy);
            $copied++;
        }
    }

    File::delete(collect(File::glob("{$folder}/database/*.sqlite"))->sortDesc()->slice((int) $this->option('keep'))->all());
    $this->info("Backup ready: {$target} ({$copied} new files).");
})->purpose('Back up the database and the private files');

Schedule::command('backup:run')->dailyAt('07:00');
Schedule::command('indicators:calculate')->dailyAt('05:00');
Schedule::command('alerts:trigger')->dailyAt('11:00');
// Envía los correos en cola sin necesitar un worker permanente.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
