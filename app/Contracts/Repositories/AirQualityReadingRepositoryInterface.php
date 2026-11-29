<?php

namespace App\Contracts\Repositories;

use App\DataTransferObjects\AirQualityMeasurement;
use App\Models\AirQualityReading;
use App\Models\Location;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends RepositoryInterface<AirQualityReading>
 */
interface AirQualityReadingRepositoryInterface extends RepositoryInterface
{
    /**
     * Insert or update readings keyed by (location, measured_at).
     *
     * @param  list<AirQualityMeasurement>  $measurements
     * @return int Number of rows affected.
     */
    public function upsertForLocation(Location $location, array $measurements): int;

    public function latestForLocation(Location $location): ?AirQualityReading;

    /**
     * @return Collection<int, AirQualityReading>
     */
    public function historyForLocation(Location $location, CarbonInterface $since): Collection;

    /**
     * Hourly US AQI values per location since the given time (one query).
     *
     * @return array<int, list<int|null>> location_id => chronological AQI values
     */
    public function aqiSeriesSince(CarbonInterface $since): array;
}
