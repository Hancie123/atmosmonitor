<?php

namespace Tests\Feature;

use App\Contracts\Services\AirQualityProviderInterface;
use App\Exceptions\AirQualityProviderException;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\OpenMeteo;
use Tests\TestCase;

class OpenMeteoAirQualityProviderTest extends TestCase
{
    private function provider(): AirQualityProviderInterface
    {
        return $this->app->make(AirQualityProviderInterface::class);
    }

    public function test_it_maps_geocoding_results(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(OpenMeteo::geocoding())]);

        $results = $this->provider()->searchLocations('Kathmandu');

        $this->assertCount(1, $results);
        $this->assertSame('Kathmandu', $results[0]->name);
        $this->assertSame('Bagmati Province', $results[0]->region);
        $this->assertSame('NP', $results[0]->countryCode);
        $this->assertSame('Asia/Kathmandu', $results[0]->timezone);
    }

    public function test_it_returns_empty_list_when_no_results(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(['generationtime_ms' => 0.1])]);

        $this->assertSame([], $this->provider()->searchLocations('zzzz'));
    }

    public function test_it_splits_hourly_data_into_history_and_forecast(): void
    {
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(OpenMeteo::airQuality(122))]);

        $snapshot = $this->provider()->fetchSnapshot(27.7, 85.32);

        $this->assertSame(122, $snapshot->current->usAqi);
        $this->assertSame(51.1, $snapshot->current->pm2_5);
        $this->assertCount(6, $snapshot->history);
        $this->assertCount(3, $snapshot->forecast);
        $this->assertTrue($snapshot->current->measuredAt->isUtc());
    }

    public function test_it_wraps_upstream_failures(): void
    {
        config(['atmosmonitor.provider.retries' => 0]);
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response('boom', 500)]);

        $this->expectException(AirQualityProviderException::class);

        $this->provider()->fetchSnapshot(27.7, 85.32);
    }

    public function test_it_rejects_payload_without_current_conditions(): void
    {
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(['hourly' => []])]);

        $this->expectException(AirQualityProviderException::class);

        $this->provider()->fetchSnapshot(27.7, 85.32);
    }
}
