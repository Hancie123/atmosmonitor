<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\LocationResource;
use App\Services\AirQualityService;
use App\Services\AlertFeedService;
use App\Services\DeviceService;
use App\Services\TelemetryService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
        private readonly DeviceService $devices,
        private readonly AlertFeedService $alerts,
    ) {}

    public function show(): JsonResponse
    {
        $locations = $this->airQuality->trackedLocations();

        return response()->json([
            'stats' => [
                'locations' => $locations->count(),
                'unhealthy_locations' => $locations->filter(fn ($location) => ($location->latestReading?->us_aqi ?? 0) > 100)->count(),
                ...$this->telemetry->stats(),
            ],
            'locations' => LocationResource::collection($locations->take(6))->resolve(),
            'devices' => DeviceResource::collection($this->devices->all()->take(6))->resolve(),
            'alertsEnabled' => $this->alerts->isEnabled(),
        ]);
    }

    /**
     * Recent alerts from the alerts microservice; an empty list when it is unavailable.
     */
    public function alerts(): JsonResponse
    {
        return response()->json(['data' => $this->alerts->recent()]);
    }
}
