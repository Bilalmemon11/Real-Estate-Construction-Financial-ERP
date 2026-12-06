<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Automatic nightly SQLite database backup (11:55 PM daily, keeps last 30 backups)
Schedule::command('db:backup --keep=30')
    ->dailyAt('23:55')
    ->timezone(config('app.timezone', 'Asia/Karachi'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backup.log'));
