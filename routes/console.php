<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('attendance:codes --sync')->twiceDaily(2, 14);
Schedule::command('attendance:purge-photos')->dailyAt('20:00'); // 20:00 UTC = 04:00 WITA
