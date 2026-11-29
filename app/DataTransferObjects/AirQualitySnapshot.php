<?php

namespace App\DataTransferObjects;

/**
 * Current conditions plus hourly history and forecast for one location.
 */
final readonly class AirQualitySnapshot
{
    /**
     * @param  list<AirQualityMeasurement>  $history  Hourly measurements up to and including now.
     * @param  list<AirQualityMeasurement>  $forecast  Hourly measurements after now.
     */
    public function __construct(
        public AirQualityMeasurement $current,
        public array $history = [],
        public array $forecast = [],
    ) {}
}
