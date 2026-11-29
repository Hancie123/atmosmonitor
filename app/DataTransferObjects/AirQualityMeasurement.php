<?php

namespace App\DataTransferObjects;

use Carbon\CarbonImmutable;

/**
 * A single point-in-time air-quality measurement (UTC).
 */
final readonly class AirQualityMeasurement
{
    public function __construct(
        public CarbonImmutable $measuredAt,
        public ?int $usAqi = null,
        public ?int $europeanAqi = null,
        public ?float $pm2_5 = null,
        public ?float $pm10 = null,
        public ?float $ozone = null,
        public ?float $nitrogenDioxide = null,
        public ?float $sulphurDioxide = null,
        public ?float $carbonMonoxide = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'measured_at' => $this->measuredAt->utc()->toDateTimeString(),
            'us_aqi' => $this->usAqi,
            'european_aqi' => $this->europeanAqi,
            'pm2_5' => $this->pm2_5,
            'pm10' => $this->pm10,
            'ozone' => $this->ozone,
            'nitrogen_dioxide' => $this->nitrogenDioxide,
            'sulphur_dioxide' => $this->sulphurDioxide,
            'carbon_monoxide' => $this->carbonMonoxide,
        ];
    }
}
