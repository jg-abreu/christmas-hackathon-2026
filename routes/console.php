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

Artisan::command('reports:weekly {--week= : ISO week like 2026-51, the last full week by default} {--dry-run : print the report instead of sending it}', function () {
    $week = $this->option('week') ?: \App\Reports\WeeklyReport::lastKey();
    if (\App\Reports\WeeklyReport::startOf($week) === null) {
        $this->error("Not a week: $week (use 2026-51)");

        return 1;
    }
    $report = \App\Reports\WeeklyReport::build($week, app(\App\Support\Checklist::class));
    if ($report->isEmpty()) {
        $this->info("Week $week has nothing to report.");

        return 0;
    }
    $this->output->write($report->text());

    return 0;
})->purpose('Build the weekly report for the city (prints it; sending comes with --send)');
