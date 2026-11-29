<?php

namespace App\DataTransferObjects;

use Carbon\CarbonImmutable;

/**
 * Current surface weather for a location.
 */
final readonly class WeatherSnapshot
{
    public function __construct(
        public CarbonImmutable $observedAt,
        public ?float $temperature = null,
        public ?float $apparentTemperature = null,
        public ?int $humidity = null,
        public ?float $windSpeed = null,
        public ?float $uvIndex = null,
        public ?int $weatherCode = null,
        public bool $isDay = true,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'observed_at' => $this->observedAt->toIso8601ZuluString(),
            'temperature' => $this->temperature,
            'apparent_temperature' => $this->apparentTemperature,
            'humidity' => $this->humidity,
            'wind_speed' => $this->windSpeed,
            'uv_index' => $this->uvIndex,
            'weather_code' => $this->weatherCode,
            'is_day' => $this->isDay,
        ];
    }
}
