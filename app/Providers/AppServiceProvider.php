<?php

namespace App\Providers;

use App\Http\Middleware\AuthenticateDevice;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Per-device limit; falls back to IP for unauthenticated calls.
        RateLimiter::for('telemetry', function (Request $request) {
            $device = $request->attributes->get(AuthenticateDevice::ATTRIBUTE);

            return Limit::perMinute(config('atmosmonitor.device_rate_limit'))
                ->by($device ? 'device:'.$device->id : 'ip:'.$request->ip());
        });
    }
}
