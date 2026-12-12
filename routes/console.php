<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatic 24/7 Tipsoi Cloud attendance sync every minute when server cron runs `php artisan schedule:run`
Schedule::command('tipsoi:sync-attendance')
    ->everyMinute()
    ->withoutOverlapping(5);
