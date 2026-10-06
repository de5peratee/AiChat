<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Метрики Horizon (throughput/wait) пишутся только по снапшотам — иначе UI пуст.
Schedule::command('horizon:snapshot')->everyFiveMinutes();
