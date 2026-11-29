<?php

namespace App\Http\Controllers\Admin;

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
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Locations/Index', [
            'locations' => LocationResource::collection($this->airQuality->trackedLocations())->resolve(),
        ]);
    }

    /**
     * Geocoding lookup used by the search box (JSON).
     */
    public function search(SearchLocationRequest $request): JsonResponse
    {
        try {
            $results = $this->airQuality->search($request->validated('q'));
        } catch (AirQualityProviderException) {
            return response()->json(['message' => 'Location search is temporarily unavailable.'], 503);
        }

        return response()->json([
            'data' => array_map(fn (GeocodedLocation $location) => $location->toArray(), $results),
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        try {
            $location = $this->airQuality->track($request->toGeocodedLocation());
        } catch (AirQualityProviderException) {
            return back()->with('error', 'Could not retrieve air quality data. Please try again shortly.');
        }

        return to_route('admin.locations.show', $location)
            ->with('success', "Now monitoring {$location->displayName()}.");
    }

    public function show(Location $location): Response
    {
        $location->load(['latestReading', 'latestSensorReading']);

        return Inertia::render('Admin/Locations/Show', [
            'location' => LocationResource::make($location)->resolve(),
            'history' => AirQualityReadingResource::collection($this->airQuality->history($location))->resolve(),
            'sensorHistory' => SensorReadingResource::collection($this->telemetry->locationHistory($location))->resolve(),
            'forecast' => Inertia::defer(fn () => $this->airQuality->forecast($location)),
        ]);
    }

    public function refresh(Location $location): RedirectResponse
    {
        try {
            $this->airQuality->sync($location);
        } catch (AirQualityProviderException) {
            return back()->with('error', 'Refresh failed: the air quality provider is unavailable.');
        }

        return back()->with('success', 'Air quality data refreshed.');
    }

    public function toggleFavorite(Location $location): RedirectResponse
    {
        $this->airQuality->toggleFavorite($location);

        return back();
    }

    public function destroy(Location $location): RedirectResponse
    {
        $name = $location->displayName();
        $this->airQuality->untrack($location);

        return to_route('admin.locations.index')->with('success', "Stopped monitoring {$name}.");
    }
}
