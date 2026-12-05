<?php

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\DeviceController;
use App\Http\Controllers\Api\V1\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\DeviceTelemetryController;
use App\Http\Controllers\Api\V1\Site\LocationController as SiteLocationController;
use App\Http\Controllers\Api\V1\Site\OverviewController;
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

/*
|--------------------------------------------------------------------------
| SPA API (v1)
|--------------------------------------------------------------------------
|
| JSON endpoints for the separate React frontend. The SPA is served from the
| same site as this API, so it authenticates with Sanctum's cookie session:
| GET /sanctum/csrf-cookie, then POST /api/v1/auth/login.
|
*/

Route::prefix('v1/site')->name('api.v1.site.')->middleware('throttle:120,1')->group(function () {
    Route::get('overview', [OverviewController::class, 'show'])->name('overview');
    Route::get('weather', [OverviewController::class, 'weather'])->name('weather');
    Route::get('stations', [OverviewController::class, 'stations'])->name('stations');

    Route::prefix('locations/{location}')->name('locations.')->controller(SiteLocationController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('forecast', 'forecast')->name('forecast');
        Route::get('weather', 'weather')->name('weather');
    });
});

Route::prefix('v1/auth')->name('api.v1.auth.')->controller(SessionController::class)->group(function () {
    Route::post('login', 'store')->middleware('throttle:20,1')->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('user', 'show')->name('user');
        Route::post('logout', 'destroy')->name('logout');
    });
});

Route::prefix('v1/admin')->name('api.v1.admin.')->middleware('auth:sanctum')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'show'])->name('dashboard');
    Route::get('alerts', [DashboardController::class, 'alerts'])->name('alerts');

    Route::prefix('locations')->name('locations.')->controller(AdminLocationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('search', 'search')->middleware('throttle:30,1')->name('search');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
        Route::get('{location}', 'show')->name('show');
        Route::post('{location}/refresh', 'refresh')->middleware('throttle:10,1')->name('refresh');
        Route::patch('{location}/favorite', 'toggleFavorite')->name('favorite');
        Route::delete('{location}', 'destroy')->name('destroy');
    });

    Route::prefix('devices')->name('devices.')->controller(DeviceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('{device}', 'show')->name('show');
        Route::patch('{device}', 'update')->name('update');
        Route::post('{device}/rotate-token', 'rotateToken')->name('rotate-token');
        Route::post('{device}/revoke', 'revoke')->name('revoke');
        Route::delete('{device}', 'destroy')->name('destroy');
    });
});
