<?php

namespace App\Services;

use App\Contracts\Repositories\AirQualityReadingRepositoryInterface;
use App\Contracts\Repositories\LocationRepositoryInterface;
use App\Contracts\Services\AirQualityProviderInterface;
use App\DataTransferObjects\AirQualityMeasurement;
use App\DataTransferObjects\GeocodedLocation;
use App\Exceptions\AirQualityProviderException;
use App\Models\AirQualityReading;
use App\Models\Location;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Application service orchestrating the provider and the repositories.
 * Controllers and console commands depend on this class only.
 */
class AirQualityService
{
    public function __construct(
        private readonly AirQualityProviderInterface $provider,
        private readonly LocationRepositoryInterface $locations,
        private readonly AirQualityReadingRepositoryInterface $readings,
        private readonly ConnectionInterface $db,
        private readonly CacheRepository $cache,
    ) {}

    /**
     * @return list<GeocodedLocation>
     *
     * @throws AirQualityProviderException
     */
    public function search(string $query): array
    {
        $normalized = mb_strtolower(trim($query));

        // Cached as plain arrays: the cache store refuses to unserialize objects.
        $rows = $this->cache->remember(
            'atmos:search:'.md5($normalized),
            config('atmosmonitor.search_cache_ttl'),
            fn () => array_map(
                fn (GeocodedLocation $location) => $location->toArray(),
                $this->provider->searchLocations($normalized),
            ),
        );

        return array_map(fn (array $row) => GeocodedLocation::fromArray($row), $rows);
    }

    /**
     * @return Collection<int, Location>
     */
    public function trackedLocations(): Collection
    {
        return $this->locations->allWithLatestReading();
    }

    /**
     * Start tracking a location and record its initial readings.
     * Upstream data is fetched before any write, so a provider failure leaves no partial state.
     *
     * @throws AirQualityProviderException
     */
    public function track(GeocodedLocation $geocoded): Location
    {
        if ($existing = $this->locations->findByCoordinates($geocoded->latitude, $geocoded->longitude)) {
            return $existing;
        }

        $snapshot = $this->provider->fetchSnapshot($geocoded->latitude, $geocoded->longitude);

        return $this->db->transaction(function () use ($geocoded, $snapshot) {
            $location = $this->locations->firstOrCreateFromGeocoded($geocoded);

            $this->readings->upsertForLocation($location, [...$snapshot->history, $snapshot->current]);
            $this->cacheForecast($location, $snapshot->forecast);

            return $this->locations->markSynced($location);
        });
    }

    /**
     * Pull the latest data for a location and persist it.
     *
     * @throws AirQualityProviderException
     */
    public function sync(Location $location): ?AirQualityReading
    {
        $snapshot = $this->provider->fetchSnapshot($location->latitude, $location->longitude);

        $this->db->transaction(function () use ($location, $snapshot) {
            $this->readings->upsertForLocation($location, [...$snapshot->history, $snapshot->current]);
            $this->locations->markSynced($location);
        });

        $this->cacheForecast($location, $snapshot->forecast);

        return $this->readings->latestForLocation($location);
    }

    /**
     * Sync every tracked location, isolating failures per location.
     *
     * @return array{synced: int, failed: int}
     */
    public function syncAll(?callable $onProgress = null): array
    {
        $result = ['synced' => 0, 'failed' => 0];

        foreach ($this->locations->all() as $location) {
            try {
                $this->sync($location);
                $result['synced']++;
                $onProgress && $onProgress($location, true);
            } catch (AirQualityProviderException $e) {
                $result['failed']++;
                Log::error('Air quality sync failed', ['location_id' => $location->id, 'error' => $e->getMessage()]);
                $onProgress && $onProgress($location, false);
            }
        }

        return $result;
    }

    /**
     * @return Collection<int, AirQualityReading>
     */
    public function history(Location $location): Collection
    {
        return $this->readings->historyForLocation(
            $location,
            now()->subHours(config('atmosmonitor.history_hours')),
        );
    }

    /**
     * Forecast is served from cache; on a miss it is fetched (and readings refreshed).
     *
     * @return list<array<string, mixed>>
     */
    public function forecast(Location $location): array
    {
        $cached = $this->cache->get($this->forecastKey($location));

        if ($cached !== null) {
            return $cached;
        }

        try {
            $this->sync($location);
        } catch (AirQualityProviderException) {
            return [];
        }

        return $this->cache->get($this->forecastKey($location), []);
    }

    /**
     * Compact AQI series per location for sparklines.
     *
     * @return array<int, list<int|null>>
     */
    public function recentTrends(int $hours = 24): array
    {
        return $this->readings->aqiSeriesSince(now()->subHours($hours));
    }

    /**
     * Current weather, cached per location. Returns null when the provider is unavailable.
     *
     * @return array<string, mixed>|null
     */
    public function currentWeather(Location $location): ?array
    {
        try {
            return $this->cache->remember(
                "atmos:weather:{$location->id}",
                config('atmosmonitor.weather_cache_ttl'),
                fn () => $this->provider->fetchCurrentWeather($location->latitude, $location->longitude)->toArray(),
            );
        } catch (AirQualityProviderException) {
            return null;
        }
    }

    public function toggleFavorite(Location $location): Location
    {
        return $this->locations->toggleFavorite($location);
    }

    public function untrack(Location $location): void
    {
        $this->locations->delete($location);
        $this->cache->forget($this->forecastKey($location));
    }

    /**
     * @param  list<AirQualityMeasurement>  $forecast
     */
    private function cacheForecast(Location $location, array $forecast): void
    {
        $this->cache->put(
            $this->forecastKey($location),
            array_map(fn (AirQualityMeasurement $m) => $m->toArray(), $forecast),
            config('atmosmonitor.forecast_cache_ttl'),
        );
    }

    private function forecastKey(Location $location): string
    {
        return "atmos:forecast:{$location->id}";
    }
}
