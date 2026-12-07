<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('jobs:expire')
    // ->hourly()
    ->everyMinute()

    ->timezone('Asia/Damascus')
    ->withoutOverlapping(60)
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/expired-jobs.log'))
    ->onFailure(function (Stringable $output) {
        Log::error('Task execution failed: [jobs:expire]', [
            'output' => trim((string) $output),
        ]);
    });

Schedule::command('reports:generate-weekly')
    // ->weekly()
    ->everyMinute()
    ->timezone('Asia/Damascus')
    ->withoutOverlapping(60)
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/weekly_reports.log'))
    ->onFailure(function (Stringable $output) {
        Log::error('Task execution failed: [reports:generate-weekly]', [
            'output' => trim((string) $output),
        ]);
    });

