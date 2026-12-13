<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cadangan harian (butuh scheduler berjalan). Tanpa scheduler, cadangan tetap dibuat otomatis saat ada yang masuk.
Schedule::command('rapor:cadangan')->dailyAt('18:00');
