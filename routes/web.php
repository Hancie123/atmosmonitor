<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LocationController as SiteLocationController;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware\EncryptHistory;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/air-quality/{location}', [SiteLocationController::class, 'show'])->name('site.locations.show');

/*
|--------------------------------------------------------------------------
| Admin system
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
    });

    // History encryption keeps admin data (e.g. one-time device tokens) out of readable browser history.
    Route::middleware(['auth', EncryptHistory::class])->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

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
});
