<?php

namespace App\Services\Aqi;

/**
 * Computes the US EPA AQI from particulate concentrations (µg/m³).
 *
 * Uses the 2024 EPA PM2.5 breakpoints. Values are applied to instantaneous
 * sensor readings, so results indicate current conditions rather than the
 * official 24-hour-averaged index.
 *
 * @see https://www.epa.gov/system/files/documents/2024-02/pm-naaqs-air-quality-index-fact-sheet.pdf
 */
class UsAqiCalculator
{
    /** [C_low, C_high, I_low, I_high] */
    private const PM2_5 = [
        [0.0, 9.0, 0, 50],
        [9.1, 35.4, 51, 100],
        [35.5, 55.4, 101, 150],
        [55.5, 125.4, 151, 200],
        [125.5, 225.4, 201, 300],
        [225.5, 325.4, 301, 500],
    ];

    private const PM10 = [
        [0, 54, 0, 50],
        [55, 154, 51, 100],
        [155, 254, 101, 150],
        [255, 354, 151, 200],
        [355, 424, 201, 300],
        [425, 604, 301, 500],
    ];

    public function forPm25(?float $concentration): ?int
    {
        if ($concentration === null || $concentration < 0) {
            return null;
        }

        // EPA: truncate PM2.5 to one decimal place.
        return $this->interpolate(floor($concentration * 10) / 10, self::PM2_5);
    }

    public function forPm10(?float $concentration): ?int
    {
        if ($concentration === null || $concentration < 0) {
            return null;
        }

        // EPA: truncate PM10 to an integer.
        return $this->interpolate(floor($concentration), self::PM10);
    }

    /**
     * The overall AQI is the maximum of the individual pollutant indices.
     */
    public function overall(?float $pm2_5, ?float $pm10): ?int
    {
        $indices = array_filter([$this->forPm25($pm2_5), $this->forPm10($pm10)], fn ($v) => $v !== null);

        return $indices === [] ? null : max($indices);
    }

    /**
     * @param  list<array{0: float|int, 1: float|int, 2: int, 3: int}>  $table
     */
    private function interpolate(float $c, array $table): int
    {
        foreach ($table as [$cLow, $cHigh, $iLow, $iHigh]) {
            if ($c <= $cHigh) {
                return (int) round((($iHigh - $iLow) / ($cHigh - $cLow)) * (max($c, $cLow) - $cLow) + $iLow);
            }
        }

        // Beyond the top of the scale.
        return 500;
    }
}
