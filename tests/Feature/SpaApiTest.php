<?php

namespace Tests\Feature;

use App\Models\AirQualityReading;
use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\OpenMeteo;
use Tests\TestCase;

/**
 * JSON API consumed by the separate React frontend.
 */
class SpaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_overview_is_public_and_selects_the_worst_station_by_default(): void
    {
        $clean = Location::factory()->create(['name' => 'Bergen']);
        AirQualityReading::factory()->for($clean)->create(['us_aqi' => 20]);
        $polluted = Location::factory()->create(['name' => 'Delhi']);
        AirQualityReading::factory()->for($polluted)->create(['us_aqi' => 180]);

        $this->getJson('/api/v1/site/overview')
            ->assertOk()
            ->assertJsonCount(2, 'locations')
            ->assertJsonPath('selectedId', $polluted->id)
            ->assertJsonStructure(['selectedHistory', 'trends', 'generatedAt', 'network' => ['sensors_online', 'readings_24h']]);

        $this->getJson("/api/v1/site/overview?station={$clean->id}")->assertJsonPath('selectedId', $clean->id);
    }

    public function test_public_location_detail_includes_sensor_data_and_stations(): void
    {
        $location = Location::factory()->create();
        $device = Device::factory()->create(['location_id' => $location->id]);
        SensorReading::factory()->for($device)->create(['location_id' => $location->id, 'us_aqi' => 57]);

        $this->getJson("/api/v1/site/locations/{$location->id}")
            ->assertOk()
            ->assertJsonPath('location.latest_sensor_reading.us_aqi', 57)
            ->assertJsonCount(1, 'sensorHistory')
            ->assertJsonPath('stations.0.id', $location->id);
    }

    public function test_station_index_exposes_only_public_fields(): void
    {
        $location = Location::factory()->create(['name' => 'Kathmandu']);

        $this->getJson('/api/v1/site/stations')
            ->assertOk()
            ->assertExactJson(['data' => [$location->only(['id', 'name', 'region', 'country', 'country_code'])]]);
    }

    public function test_admin_endpoints_require_authentication(): void
    {
        $location = Location::factory()->create();

        $this->getJson('/api/v1/auth/user')->assertUnauthorized();
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
        $this->deleteJson("/api/v1/admin/locations/{$location->id}")->assertUnauthorized();
        $this->postJson('/api/v1/admin/devices', ['name' => 'Rogue'])->assertUnauthorized();

        $this->assertModelExists($location);
        $this->assertSame(0, Device::count());
    }

    public function test_spa_can_log_in_with_a_cookie_session_and_log_out(): void
    {
        $user = User::factory()->create(['email' => 'admin@example.com', 'password' => 'secret-password']);

        $this->withHeader('Referer', 'http://localhost')
            ->postJson('/api/v1/auth/login', ['email' => 'admin@example.com', 'password' => 'secret-password'])
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@example.com')
            ->assertJsonStructure(['app' => ['name', 'environment']]);

        $this->assertAuthenticatedAs($user);

        $this->withHeader('Referer', 'http://localhost')->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_login_rejects_wrong_credentials(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'password' => 'secret-password']);

        $this->withHeader('Referer', 'http://localhost')
            ->postJson('/api/v1/auth/login', ['email' => 'admin@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_dashboard_returns_stats_and_alert_feed_separately(): void
    {
        $this->actingAs(User::factory()->create());
        $location = Location::factory()->create();
        AirQualityReading::factory()->for($location)->create(['us_aqi' => 150]);

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('stats.locations', 1)
            ->assertJsonPath('stats.unhealthy_locations', 1)
            ->assertJsonStructure(['locations', 'devices', 'alertsEnabled']);

        $this->getJson('/api/v1/admin/alerts')->assertOk()->assertJsonPath('data', []);
    }

    public function test_admin_can_track_a_location(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(OpenMeteo::airQuality(122))]);

        $this->postJson('/api/v1/admin/locations', [
            'external_id' => 1283240,
            'name' => 'Kathmandu',
            'country' => 'Nepal',
            'country_code' => 'NP',
            'latitude' => 27.70169,
            'longitude' => 85.3206,
            'timezone' => 'Asia/Kathmandu',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Kathmandu')
            ->assertJsonPath('data.latest_reading.us_aqi', 122);
    }

    public function test_tracking_reports_provider_outage(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(null, 500)]);

        $this->postJson('/api/v1/admin/locations', [
            'name' => 'Kathmandu',
            'latitude' => 27.70169,
            'longitude' => 85.3206,
            'timezone' => 'Asia/Kathmandu',
        ])->assertStatus(503);

        $this->assertSame(0, Location::count());
    }

    public function test_admin_can_toggle_favorite_and_untrack_a_location(): void
    {
        $this->actingAs(User::factory()->create());
        $location = Location::factory()->create(['is_favorite' => false]);

        $this->patchJson("/api/v1/admin/locations/{$location->id}/favorite")->assertOk()->assertJsonPath('data.is_favorite', true);
        $this->deleteJson("/api/v1/admin/locations/{$location->id}")->assertNoContent();

        $this->assertModelMissing($location);
    }

    public function test_provisioning_returns_a_working_token_once(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/admin/devices', ['name' => 'Rooftop'])
            ->assertCreated()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.name', 'Rooftop');

        $token = $response->json('token');
        $device = Device::sole();
        $this->assertStringStartsWith('atm_', $token);

        $this->getJson("/api/v1/admin/devices/{$device->uuid}")->assertOk()->assertJsonMissingPath('token');

        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/v1/device')->assertOk();
    }

    public function test_rotating_a_token_invalidates_the_old_one(): void
    {
        $this->actingAs(User::factory()->create());
        $device = Device::factory()->withToken('atm_old_token_value_aaaaaaaaaaaaaaaaaaaaaaa')->create();

        $newToken = $this->postJson("/api/v1/admin/devices/{$device->uuid}/rotate-token")->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer atm_old_token_value_aaaaaaaaaaaaaaaaaaaaaaa')->getJson('/api/v1/device')->assertUnauthorized();
        $this->withHeader('Authorization', "Bearer {$newToken}")->getJson('/api/v1/device')->assertOk();
    }

    public function test_admin_can_assign_revoke_and_delete_a_device(): void
    {
        $this->actingAs(User::factory()->create());
        $device = Device::factory()->create();
        $location = Location::factory()->create();

        $this->patchJson("/api/v1/admin/devices/{$device->uuid}", ['location_id' => $location->id])
            ->assertOk()
            ->assertJsonPath('data.location.id', $location->id);

        $this->postJson("/api/v1/admin/devices/{$device->uuid}/revoke")->assertOk()->assertJsonPath('data.status', 'revoked');

        $this->deleteJson("/api/v1/admin/devices/{$device->uuid}")->assertNoContent();
        $this->assertModelMissing($device);
    }
}
