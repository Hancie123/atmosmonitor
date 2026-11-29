<?php

namespace App\Contracts\Services;

use App\DataTransferObjects\AirQualitySnapshot;
use App\DataTransferObjects\GeocodedLocation;
use App\DataTransferObjects\WeatherSnapshot;
use App\Exceptions\AirQualityProviderException;

/**
 * Abstraction over the upstream air-quality data source.
 */
interface AirQualityProviderInterface
{
    /**
     * @return list<GeocodedLocation>
     *
     * @throws AirQualityProviderException
     */
    public function searchLocations(string $query, int $limit = 8): array;

    /**
     * @throws AirQualityProviderException
     */
    public function fetchSnapshot(float $latitude, float $longitude): AirQualitySnapshot;

    /**
     * @throws AirQualityProviderException
     */
    public function fetchCurrentWeather(float $latitude, float $longitude): WeatherSnapshot;
}
