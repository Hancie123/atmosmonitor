<?php

namespace App\DataTransferObjects;

/**
 * Outcome of ingesting a telemetry batch: how many readings were stored and the worst AQI among them.
 */
final readonly class IngestedTelemetry
{
    public function __construct(
        public int $accepted,
        public ?int $peakUsAqi,
        public ?string $peakRecordedAt,
    ) {}

    /**
     * @param  list<array{recorded_at: string, us_aqi: int|null}>  $rows
     */
    public static function fromRows(array $rows): self
    {
        $peak = null;

        foreach ($rows as $row) {
            if ($row['us_aqi'] !== null && ($peak === null || $row['us_aqi'] > $peak['us_aqi'])) {
                $peak = $row;
            }
        }

        return new self(count($rows), $peak['us_aqi'] ?? null, $peak['recorded_at'] ?? null);
    }
}
