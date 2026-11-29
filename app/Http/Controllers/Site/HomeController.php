<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Resources\AirQualityReadingResource;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AirQualityService;
use App\Services\TelemetryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public website landing page (read-only).
 */
class HomeController extends Controller
{
    public function __construct(
        private readonly AirQualityService $airQuality,
        private readonly TelemetryService $telemetry,
    ) {}

    public function __invoke(Request $request): Response
    {
        $stats = $this->telemetry->stats();
        $locations = $this->airQuality->trackedLocations();

        // Selected station: ?station=ID, otherwise the station with the highest current AQI.
        $selected = $locations->firstWhere('id', (int) $request->query('station'))
            ?? $locations->sortByDesc(fn (Location $l) => $l->latestReading?->us_aqi ?? -1)->first();

        return Inertia::render('Site/Home', [
            'locations' => LocationResource::collection($locations)->resolve(),
            'selectedId' => $selected?->id,
            'selectedHistory' => $selected
                ? AirQualityReadingResource::collection($this->airQuality->history($selected))->resolve()
                : [],
            'trends' => (object) $this->airQuality->recentTrends(),
            // Weather is fetched (and cached) after first paint.
            'weather' => Inertia::defer(fn () => (object) $locations
                ->mapWithKeys(fn (Location $location) => [$location->id => $this->airQuality->currentWeather($location)])
                ->all()),
            'generatedAt' => now()->toIso8601ZuluString(),
            'network' => [
                'sensors_online' => $stats['devices_online'],
                'readings_24h' => $stats['readings_24h'],
            ],
        ]);
    }
}
