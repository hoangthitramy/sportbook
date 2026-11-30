<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chạy bằng: php artisan schedule:work (dev) hoặc cron `* * * * * php artisan schedule:run`.
Schedule::command('bookings:sweep')->everyMinute()->withoutOverlapping();
