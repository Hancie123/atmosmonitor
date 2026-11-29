<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Resources\AirQualityReadingResource;
use App\Http\Resources\LocationResource;
use App\Http\Resources\SensorReadingResource;
use App\Models\Location;
use App\Services\AirQualityService;
use App\Services\TelemetryService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public, read-only location detail page.
 */
class LocationController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
    ) {}

    public function show(Location $location): Response
    {
        $location->load(['latestReading', 'latestSensorReading']);

        return Inertia::render('Site/Location', [
            'location' => LocationResource::make($location)->resolve(),
            'history' => AirQualityReadingResource::collection($this->airQuality->history($location))->resolve(),
            'sensorHistory' => SensorReadingResource::collection($this->telemetry->locationHistory($location))->resolve(),
            'forecast' => Inertia::defer(fn () => $this->airQuality->forecast($location)),
            'weather' => Inertia::defer(fn () => $this->airQuality->currentWeather($location)),
            'stations' => $this->airQuality->trackedLocations()
                ->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'latitude' => $l->latitude, 'longitude' => $l->longitude, 'us_aqi' => $l->latestReading?->us_aqi])
                ->values(),
        ]);
    }
}
