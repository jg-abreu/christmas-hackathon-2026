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

Artisan::command('reports:weekly {--week= : ISO week like 2026-51, the last full week by default} {--send : e-mail it to WEEKLY_REPORT_TO, once per week} {--dry-run : only print it (the default)}', function () {
    $week = $this->option('week') ?: \App\Reports\WeeklyReport::lastKey();
    $start = \App\Reports\WeeklyReport::startOf($week);
    if ($start === null || $start->endOfWeek(\Carbon\CarbonImmutable::SUNDAY)->endOfDay()->isFuture()) {
        $this->error("Not a finished week: $week (use 2026-51)");

        return 1;
    }
    $report = \App\Reports\WeeklyReport::build($week, app(\App\Support\Checklist::class));
    if (! $this->option('send') || $this->option('dry-run')) {
        $this->output->write($report->isEmpty() ? "Week $week has nothing to report.\n" : $report->text());

        return 0;
    }

    // The cron runs this every hour; the report goes out on Monday from 9h, or later if that run failed.
    $now = \Carbon\CarbonImmutable::now();
    if (! $this->option('week') && $now->isMonday() && $now->hour < 9) {
        $this->info('Too early, the report goes out from 9h.');

        return 0;
    }
    if (\App\Models\SentWeeklyReport::where('week', $week)->exists()) {
        $this->info("Week $week was already sent.");

        return 0;
    }
    if (! $report->isWorthSending()) {
        $this->info("Week $week has no new audits, nothing sent.");

        return 0;
    }
    $to = config('reports.weekly_to');
    if ($to === []) {
        $this->error('WEEKLY_REPORT_TO is empty, nothing sent.');

        return 1;
    }
    \Illuminate\Support\Facades\Mail::to($to)->send(new \App\Mail\WeeklyReportMail($report));
    \App\Models\SentWeeklyReport::create([
        'week' => $week, 'recipients' => count($to), 'open_count' => $report->openCount(),
        'body' => $report->text(), 'sent_at' => $now,
    ]);
    $this->info("Week $week sent to ".count($to).' '.(count($to) === 1 ? 'address' : 'addresses').'.');

    return 0;
})->purpose('Build the weekly report for the city; --send e-mails it once per week');
