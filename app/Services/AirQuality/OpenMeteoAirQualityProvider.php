<?php

namespace App\Services\AirQuality;

use App\Contracts\Services\AirQualityProviderInterface;
use App\DataTransferObjects\AirQualityMeasurement;
use App\DataTransferObjects\AirQualitySnapshot;
use App\DataTransferObjects\GeocodedLocation;
use App\DataTransferObjects\WeatherSnapshot;
use App\Exceptions\AirQualityProviderException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;

/**
 * Air-quality provider backed by the public Open-Meteo APIs.
 *
 * @see https://open-meteo.com/en/docs/air-quality-api
 * @see https://open-meteo.com/en/docs/geocoding-api
 */
class OpenMeteoAirQualityProvider implements AirQualityProviderInterface
{
    /**
     * Upstream variable name => measurement constructor argument.
     */
    private const VARIABLES = [
        'us_aqi' => 'usAqi',
        'european_aqi' => 'europeanAqi',
        'pm2_5' => 'pm2_5',
        'pm10' => 'pm10',
        'ozone' => 'ozone',
        'nitrogen_dioxide' => 'nitrogenDioxide',
        'sulphur_dioxide' => 'sulphurDioxide',
        'carbon_monoxide' => 'carbonMonoxide',
    ];

    private const INTEGER_VARIABLES = ['us_aqi', 'european_aqi'];

    /**
     * @param  array{air_quality_url: string, geocoding_url: string, weather_url: string, timeout: int, retries: int, retry_delay_ms: int}  $config
     */
    public function __construct(
        private readonly HttpFactory $http,
        private readonly array $config,
    ) {}

    public function searchLocations(string $query, int $limit = 8): array
    {
        $payload = $this->get($this->config['geocoding_url'], '/search', [
            'name' => $query,
            'count' => $limit,
            'language' => 'en',
            'format' => 'json',
        ]);

        return collect($payload['results'] ?? [])
            ->filter(fn ($row) => isset($row['name'], $row['latitude'], $row['longitude']))
            ->map(fn (array $row) => GeocodedLocation::fromArray([
                'external_id' => $row['id'] ?? null,
                'name' => $row['name'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'timezone' => $row['timezone'] ?? 'UTC',
                'region' => $row['admin1'] ?? null,
                'country' => $row['country'] ?? null,
                'country_code' => $row['country_code'] ?? null,
            ]))
            ->values()
            ->all();
    }

    public function fetchSnapshot(float $latitude, float $longitude): AirQualitySnapshot
    {
        $variables = implode(',', array_keys(self::VARIABLES));

        $payload = $this->get($this->config['air_quality_url'], '/air-quality', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => $variables,
            'hourly' => $variables,
            'past_days' => 1,
            'forecast_days' => 2,
            'timezone' => 'GMT',
        ]);

        if (! isset($payload['current']['time'])) {
            throw AirQualityProviderException::invalidResponse('/air-quality', 'missing current conditions');
        }

        $current = $this->makeMeasurement($payload['current']['time'], $payload['current']);
        $hourly = $this->parseHourly($payload['hourly'] ?? []);
        $now = CarbonImmutable::now('UTC');

        return new AirQualitySnapshot(
            current: $current,
            history: array_values(array_filter($hourly, fn ($m) => $m->measuredAt->lessThanOrEqualTo($now))),
            forecast: array_values(array_filter($hourly, fn ($m) => $m->measuredAt->greaterThan($now))),
        );
    }

    public function fetchCurrentWeather(float $latitude, float $longitude): WeatherSnapshot
    {
        $payload = $this->get($this->config['weather_url'], '/forecast', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,weather_code,wind_speed_10m,uv_index',
            'timezone' => 'GMT',
        ]);

        $current = $payload['current'] ?? null;

        if (! isset($current['time'])) {
            throw AirQualityProviderException::invalidResponse('/forecast', 'missing current weather');
        }

        $float = fn (string $key) => isset($current[$key]) ? round((float) $current[$key], 1) : null;

        return new WeatherSnapshot(
            observedAt: CarbonImmutable::parse($current['time'], 'UTC'),
            temperature: $float('temperature_2m'),
            apparentTemperature: $float('apparent_temperature'),
            humidity: isset($current['relative_humidity_2m']) ? (int) $current['relative_humidity_2m'] : null,
            windSpeed: $float('wind_speed_10m'),
            uvIndex: $float('uv_index'),
            weatherCode: isset($current['weather_code']) ? (int) $current['weather_code'] : null,
            isDay: (bool) ($current['is_day'] ?? true),
        );
    }

    /**
     * @param  array<string, mixed>  $hourly
     * @return list<AirQualityMeasurement>
     */
    private function parseHourly(array $hourly): array
    {
        $measurements = [];

        foreach ($hourly['time'] ?? [] as $index => $time) {
            $values = [];

            foreach (array_keys(self::VARIABLES) as $variable) {
                $values[$variable] = $hourly[$variable][$index] ?? null;
            }

            // Skip hours for which the model has not produced any data yet.
            if (array_filter($values, fn ($v) => $v !== null) === []) {
                continue;
            }

            $measurements[] = $this->makeMeasurement($time, $values);
        }

        return $measurements;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function makeMeasurement(string $time, array $values): AirQualityMeasurement
    {
        $arguments = ['measuredAt' => CarbonImmutable::parse($time, 'UTC')];

        foreach (self::VARIABLES as $variable => $argument) {
            $value = $values[$variable] ?? null;

            $arguments[$argument] = match (true) {
                $value === null => null,
                in_array($variable, self::INTEGER_VARIABLES, true) => (int) round((float) $value),
                default => round((float) $value, 2),
            };
        }

        return new AirQualityMeasurement(...$arguments);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $baseUrl, string $path, array $query): array
    {
        try {
            /** @var Response $response */
            $response = $this->client($baseUrl)->get($path, $query)->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Air quality provider request failed', [
                'endpoint' => $path,
                'error' => $e->getMessage(),
            ]);

            throw AirQualityProviderException::requestFailed($path, $e);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw AirQualityProviderException::invalidResponse($path, 'response body is not JSON');
        }

        return $payload;
    }

    private function client(string $baseUrl): PendingRequest
    {
        return $this->http
            ->baseUrl($baseUrl)
            ->acceptJson()
            ->withUserAgent(config('app.name').'/1.0')
            ->timeout($this->config['timeout'])
            ->retry(
                $this->config['retries'] + 1,
                $this->config['retry_delay_ms'],
                fn ($exception) => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && $exception->response->serverError()),
                throw: true,
            );
    }
}
