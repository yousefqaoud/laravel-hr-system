<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Monthly attendance summary on the 1st of each month at 08:00.
Schedule::command('attendance:monthly-summary')->monthlyOn(1, '08:00');
