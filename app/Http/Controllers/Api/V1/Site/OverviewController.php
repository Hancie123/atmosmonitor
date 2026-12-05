<?php

namespace App\Http\Controllers\Api\V1\Site;

use App\Contracts\Repositories\LocationRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Resources\AirQualityReadingResource;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AirQualityService;
use App\Services\TelemetryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public, read-only data for the SPA's landing page and header search.
 */
class OverviewController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
    ) {}

    /**
     * Landing page: every station, the selected station's history and network stats.
     */
    public function show(Request $request): JsonResponse
    {
        $stats = $this->telemetry->stats();
        $locations = $this->airQuality->trackedLocations();

        $selected = $locations->firstWhere('id', (int) $request->query('station'))
            ?? $locations->sortByDesc(fn (Location $location) => $location->latestReading?->us_aqi ?? -1)->first();

        return response()->json([
            'locations' => LocationResource::collection($locations)->resolve(),
            'selectedId' => $selected?->id,
            'selectedHistory' => $selected
                ? AirQualityReadingResource::collection($this->airQuality->history($selected))->resolve()
                : [],
            'trends' => (object) $this->airQuality->recentTrends(),
            'generatedAt' => now()->toIso8601ZuluString(),
            'network' => [
                'sensors_online' => $stats['devices_online'],
                'readings_24h' => $stats['readings_24h'],
            ],
        ]);
    }

    /**
     * Current weather for every station, keyed by location id (loaded after first paint).
     */
    public function weather(): JsonResponse
    {
        return response()->json([
            'data' => (object) $this->airQuality->trackedLocations()
                ->mapWithKeys(fn (Location $location) => [$location->id => $this->airQuality->currentWeather($location)])
                ->all(),
        ]);
    }

    /**
     * Lightweight station index for the header search.
     */
    public function stations(LocationRepositoryInterface $locations): JsonResponse
    {
        return response()->json([
            'data' => $locations->all()
                ->map(fn (Location $location) => $location->only(['id', 'name', 'region', 'country', 'country_code']))
                ->values(),
        ]);
    }
}
