<?php

use App\Models\AirQualityReading;
use App\Models\SensorReading;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
|
| Run with `php artisan schedule:work` (or a cron entry invoking
| `php artisan schedule:run` every minute). In Docker this is handled
| by the dedicated `scheduler` service.
|
*/

Schedule::command('atmos:sync')
    ->hourlyAt(5)
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('model:prune', ['--model' => [AirQualityReading::class, SensorReading::class]])
    ->dailyAt('02:30')
    ->onOneServer();
