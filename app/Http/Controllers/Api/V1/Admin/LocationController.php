<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DataTransferObjects\GeocodedLocation;
use App\Exceptions\AirQualityProviderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchLocationRequest;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Resources\AirQualityReadingResource;
use App\Http\Resources\LocationResource;
use App\Http\Resources\SensorReadingResource;
use App\Models\Location;
use App\Services\AirQualityService;
use App\Services\TelemetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class LocationController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => LocationResource::collection($this->airQuality->trackedLocations())->resolve(),
        ]);
    }

    public function search(SearchLocationRequest $request): JsonResponse
    {
        try {
            $results = $this->airQuality->search($request->validated('q'));
        } catch (AirQualityProviderException) {
            return $this->providerUnavailable('Location search is temporarily unavailable.');
        }

        return response()->json([
            'data' => array_map(fn (GeocodedLocation $location) => $location->toArray(), $results),
        ]);
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        try {
            $location = $this->airQuality->track($request->toGeocodedLocation());
        } catch (AirQualityProviderException) {
            return $this->providerUnavailable('Could not retrieve air quality data. Please try again shortly.');
        }

        return response()->json([
            'data' => LocationResource::make($location->load(['latestReading', 'latestSensorReading']))->resolve(),
            'message' => "Now monitoring {$location->displayName()}.",
        ], 201);
    }

    public function show(Location $location): JsonResponse
    {
        $location->load(['latestReading', 'latestSensorReading']);

        return response()->json([
            'location' => LocationResource::make($location)->resolve(),
            'history' => AirQualityReadingResource::collection($this->airQuality->history($location))->resolve(),
            'sensorHistory' => SensorReadingResource::collection($this->telemetry->locationHistory($location))->resolve(),
        ]);
    }

    public function refresh(Location $location): JsonResponse
    {
        try {
            $this->airQuality->sync($location);
        } catch (AirQualityProviderException) {
            return $this->providerUnavailable('Refresh failed: the air quality provider is unavailable.');
        }

        return response()->json([
            'data' => LocationResource::make($location->fresh(['latestReading', 'latestSensorReading']))->resolve(),
            'message' => 'Air quality data refreshed.',
        ]);
    }

    public function toggleFavorite(Location $location): JsonResponse
    {
        return response()->json([
            'data' => LocationResource::make($this->airQuality->toggleFavorite($location))->resolve(),
        ]);
    }

    public function destroy(Location $location): Response
    {
        $this->airQuality->untrack($location);

        return response()->noContent();
    }

    private function providerUnavailable(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 503);
    }
}
