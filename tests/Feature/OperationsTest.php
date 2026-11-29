<?php

namespace Tests\Feature;

use App\Models\AirQualityReading;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\OpenMeteo;
use Tests\TestCase;

/**
 * Operational concerns: probes, scheduled sync, data retention.
 */
class OperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_liveness_probe_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_readiness_probe_reports_dependency_status(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database.status', 'ok')
            ->assertJsonPath('checks.cache.status', 'ok');
    }

    public function test_sync_command_updates_all_locations(): void
    {
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(OpenMeteo::airQuality())]);
        Location::factory()->count(2)->create();

        $this->artisan('atmos:sync')->assertSuccessful();

        $this->assertSame(12, AirQualityReading::count());
    }

    public function test_sync_command_fails_when_any_location_fails(): void
    {
        config(['atmosmonitor.provider.retries' => 0]);
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(null, 500)]);
        Location::factory()->create();

        $this->artisan('atmos:sync')->assertFailed();
    }

    public function test_sync_command_rejects_unknown_location(): void
    {
        $this->artisan('atmos:sync', ['--location' => 999])->assertFailed();
    }

    public function test_old_readings_are_pruned(): void
    {
        config(['atmosmonitor.reading_retention_days' => 30]);
        $location = Location::factory()->create();
        $old = AirQualityReading::factory()->for($location)->create(['measured_at' => now()->subDays(31)]);
        $recent = AirQualityReading::factory()->for($location)->create(['measured_at' => now()->subDay()]);

        $this->artisan('model:prune', ['--model' => [AirQualityReading::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }
}
