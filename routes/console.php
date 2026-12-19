<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo:load', function () {
    if (! \App\Support\Demo::enabled()) {
        $this->info('APP_DEMO is off, nothing to load.');

        return;
    }
    $audit = \App\Support\Demo::load();
    $this->info('Demo loaded: '.route('audits.report', $audit));
})->purpose('Replace the fictitious demo audits (only when APP_DEMO=true)');

Artisan::command('backup:database', function () {
    $path = (new \App\Support\DatabaseBackup(\Illuminate\Support\Facades\DB::connection(), storage_path('app/backups')))->run();
    $this->info('Backup written: '.$path);
})->purpose('Dump the database to storage/app/backups, keeping the last 7');
