<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\LocationResource;
use App\Services\AirQualityService;
use App\Services\AlertFeedService;
use App\Services\DeviceService;
use App\Services\TelemetryService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
        private readonly DeviceService $devices,
        private readonly AlertFeedService $alerts,
    ) {}

    public function __invoke(): Response
    {
        $locations = $this->airQuality->trackedLocations();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'locations' => $locations->count(),
                'unhealthy_locations' => $locations->filter(fn ($l) => ($l->latestReading?->us_aqi ?? 0) > 100)->count(),
                ...$this->telemetry->stats(),
            ],
            'locations' => LocationResource::collection($locations->take(6))->resolve(),
            'devices' => DeviceResource::collection($this->devices->all()->take(6))->resolve(),
            'alertsEnabled' => $this->alerts->isEnabled(),
            // Deferred: a slow alerts service never delays the first paint of the dashboard.
            'alerts' => Inertia::defer(fn () => $this->alerts->recent()),
        ]);
    }
}
