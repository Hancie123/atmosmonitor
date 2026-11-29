<?php

namespace Tests\Fixtures;

use Carbon\CarbonImmutable;

/**
 * Canned Open-Meteo API payloads for HTTP fakes.
 */
final class OpenMeteo
{
    public static function geocoding(): array
    {
        return [
            'results' => [
                [
                    'id' => 1283240,
                    'name' => 'Kathmandu',
                    'latitude' => 27.70169,
                    'longitude' => 85.3206,
                    'timezone' => 'Asia/Kathmandu',
                    'country' => 'Nepal',
                    'country_code' => 'NP',
                    'admin1' => 'Bagmati Province',
                ],
            ],
        ];
    }

    /**
     * Six past hours (including the current hour) and three forecast hours.
     */
    public static function airQuality(int $currentAqi = 122): array
    {
        $now = CarbonImmutable::now('UTC')->startOfHour();
        $times = collect(range(-5, 3))->map(fn (int $h) => $now->addHours($h)->format('Y-m-d\TH:i'));
        $series = fn (float $base) => $times->keys()->map(fn (int $i) => round($base + $i, 1))->all();

        return [
            'latitude' => 27.7,
            'longitude' => 85.32,
            'timezone' => 'GMT',
            'current' => [
                'time' => $now->format('Y-m-d\TH:i'),
                'interval' => 3600,
                'us_aqi' => $currentAqi,
                'european_aqi' => 61,
                'pm2_5' => 51.1,
                'pm10' => 51.5,
                'carbon_monoxide' => 827.0,
                'nitrogen_dioxide' => 16.1,
                'sulphur_dioxide' => 9.7,
                'ozone' => 53.0,
            ],
            'hourly' => [
                'time' => $times->all(),
                'us_aqi' => $series(100),
                'european_aqi' => $series(50),
                'pm2_5' => $series(40),
                'pm10' => $series(45),
                'carbon_monoxide' => $series(800),
                'nitrogen_dioxide' => $series(15),
                'sulphur_dioxide' => $series(9),
                'ozone' => $series(50),
            ],
        ];
    }
}
