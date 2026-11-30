<?php

use App\Http\Controllers\Api\V1\DeviceTelemetryController;
use App\Http\Controllers\Internal\V1\DeviceGatewayController;
use App\Http\Middleware\AuthenticateDevice;
use App\Http\Middleware\AuthenticateInternalService;
use App\Http\Middleware\ResolveInternalDevice;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Device API (v1)
|--------------------------------------------------------------------------
|
| Authenticated with a per-device bearer token:
|   Authorization: Bearer atm_xxxxxxxx
|
| In the microservice deployment the gateway routes these paths to the
| ingestion service instead. They stay here so the monolith (docker-compose.yml)
| keeps working, which is the strangler-fig fallback.
|
*/

Route::prefix('v1')
    ->middleware([AuthenticateDevice::class, 'throttle:telemetry'])
    ->controller(DeviceTelemetryController::class)
    ->group(function () {
        Route::get('device', 'show')->name('api.v1.device');
        Route::post('telemetry', 'store')->name('api.v1.telemetry');
    });

/*
|--------------------------------------------------------------------------
| Internal service API (v1)
|--------------------------------------------------------------------------
|
| Called only by the ingestion and processor microservices, authenticated
| with ATMOS_INTERNAL_TOKEN. The gateway / load balancer must never expose
| /api/internal/* publicly.
|
*/

Route::prefix('internal/v1/devices')
    ->name('api.internal.devices.')
    ->middleware(AuthenticateInternalService::class)
    ->controller(DeviceGatewayController::class)
    ->group(function () {
        Route::post('authenticate', 'authenticate')->name('authenticate');

        Route::middleware(ResolveInternalDevice::class)->group(function () {
            Route::post('{device}/heartbeat', 'heartbeat')->name('heartbeat');
            Route::post('{device}/telemetry', 'telemetry')->name('telemetry');
        });
    });
