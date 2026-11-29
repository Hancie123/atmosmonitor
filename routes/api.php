<?php

use App\Http\Controllers\Api\V1\DeviceTelemetryController;
use App\Http\Middleware\AuthenticateDevice;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Device API (v1)
|--------------------------------------------------------------------------
|
| Authenticated with a per-device bearer token:
|   Authorization: Bearer atm_xxxxxxxx
|
*/

Route::prefix('v1')
    ->middleware([AuthenticateDevice::class, 'throttle:telemetry'])
    ->controller(DeviceTelemetryController::class)
    ->group(function () {
        Route::get('device', 'show')->name('api.v1.device');
        Route::post('telemetry', 'store')->name('api.v1.telemetry');
    });
