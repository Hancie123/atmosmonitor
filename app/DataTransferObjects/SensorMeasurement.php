<?php

namespace App\DataTransferObjects;

use App\Models\SensorReading;
use Carbon\CarbonImmutable;

/**
 * One telemetry sample reported by a device (timestamps in UTC).
 */
final readonly class SensorMeasurement
{
    /**
     * @param  array<string, int|float|null>  $metrics  Keys from SensorReading::METRICS.
     */
    public function __construct(
        public CarbonImmutable $recordedAt,
        public array $metrics,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated payload for a single reading.
     */
    public static function fromArray(array $data, CarbonImmutable $fallbackTime): self
    {
        $recordedAt = isset($data['recorded_at'])
            ? CarbonImmutable::parse($data['recorded_at'])->utc()
            : $fallbackTime->utc();

        $metrics = [];
        foreach (SensorReading::METRICS as $metric) {
            $metrics[$metric] = isset($data[$metric]) ? $data[$metric] + 0 : null;
        }

        return new self($recordedAt->startOfSecond(), $metrics);
    }

    public function metric(string $name): int|float|null
    {
        return $this->metrics[$name] ?? null;
    }
}
