<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('kistn:audit --all')->dailyAt('02:00');
// In-process, not Schedule::command(): a child process's output (including the stderr
// log channel) is discarded to /dev/null, which hid a week of failing digests.
// Must stay every minute — see "Scheduler & Daily Digest" in CLAUDE.md.
Schedule::call(fn (): int => Artisan::call('notifications:send-digest'))
    ->name('notifications:send-digest')
    ->everyMinute();
Schedule::command('kistn:detect-churn')->dailyAt('03:00');
