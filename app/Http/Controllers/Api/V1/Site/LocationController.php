<?php

namespace App\Http\Controllers\Api\V1\Site;

use App\Http\Controllers\Controller;
use App\Http\Resources\AirQualityReadingResource;
use App\Http\Resources\LocationResource;
use App\Http\Resources\SensorReadingResource;
use App\Models\Location;
use App\Services\AirQualityService;
use App\Services\TelemetryService;
use Illuminate\Http\JsonResponse;

/**
 * Public, read-only location detail. Forecast and weather are separate
 * endpoints so a slow upstream provider never delays the first paint.
 */
class LocationController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
    ) {}

    public function show(Location $location): JsonResponse
    {
        $location->load(['latestReading', 'latestSensorReading']);

        return response()->json([
            'location' => LocationResource::make($location)->resolve(),
            'history' => AirQualityReadingResource::collection($this->airQuality->history($location))->resolve(),
            'sensorHistory' => SensorReadingResource::collection($this->telemetry->locationHistory($location))->resolve(),
            'stations' => $this->airQuality->trackedLocations()
                ->map(fn (Location $station) => [
                    'id' => $station->id,
                    'name' => $station->name,
                    'latitude' => $station->latitude,
                    'longitude' => $station->longitude,
                    'us_aqi' => $station->latestReading?->us_aqi,
                ])
                ->values(),
        ]);
    }

    public function forecast(Location $location): JsonResponse
    {
        return response()->json(['data' => $this->airQuality->forecast($location)]);
    }

    public function weather(Location $location): JsonResponse
    {
        return response()->json(['data' => $this->airQuality->currentWeather($location)]);
    }
}
