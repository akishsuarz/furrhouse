<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every morning: remind pet owners about vaccines they declined, or that are due or overdue.
Schedule::command('vaccines:remind')->dailyAt('08:00');

// Every morning: alert the admins about inventory items that reached their minimum stock.
Schedule::command('inventory:check-low-stock')->dailyAt('08:15');