<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Air Quality Provider
    |--------------------------------------------------------------------------
    |
    | Upstream endpoints used to resolve locations and retrieve air-quality
    | measurements. Defaults target the public Open-Meteo APIs, which do not
    | require an API key.
    |
    */

    'provider' => [
        'air_quality_url' => env('ATMOS_AIR_QUALITY_URL', 'https://air-quality-api.open-meteo.com/v1'),
        'geocoding_url' => env('ATMOS_GEOCODING_URL', 'https://geocoding-api.open-meteo.com/v1'),
        'weather_url' => env('ATMOS_WEATHER_URL', 'https://api.open-meteo.com/v1'),
        'timeout' => (int) env('ATMOS_HTTP_TIMEOUT', 10),
        'retries' => (int) env('ATMOS_HTTP_RETRIES', 2),
        'retry_delay_ms' => (int) env('ATMOS_HTTP_RETRY_DELAY_MS', 250),
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching & Retention
    |--------------------------------------------------------------------------
    */

    'forecast_cache_ttl' => (int) env('ATMOS_FORECAST_CACHE_TTL', 1800),

    'weather_cache_ttl' => (int) env('ATMOS_WEATHER_CACHE_TTL', 900),

    'search_cache_ttl' => (int) env('ATMOS_SEARCH_CACHE_TTL', 86400),

    'reading_retention_days' => (int) env('ATMOS_READING_RETENTION_DAYS', 30),

    'history_hours' => (int) env('ATMOS_HISTORY_HOURS', 168),

    /*
    |--------------------------------------------------------------------------
    | Field Devices (ESP32)
    |--------------------------------------------------------------------------
    |
    | report_interval is returned to devices so it can be tuned centrally.
    | rate_limit is requests per minute per device.
    |
    */

    'device_report_interval' => (int) env('ATMOS_DEVICE_REPORT_INTERVAL', 60),

    'device_rate_limit' => (int) env('ATMOS_DEVICE_RATE_LIMIT', 30),

];
