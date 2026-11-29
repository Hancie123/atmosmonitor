<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelemetryApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'atm_testtokentesttokentesttokentesttoken12';

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->device = Device::factory()
            ->withToken(self::TOKEN)
            ->create(['location_id' => Location::factory(), 'last_seen_at' => null]);
    }

    private function withDeviceToken(string $token = self::TOKEN): static
    {
        return $this->withHeader('Authorization', "Bearer {$token}");
    }

    public function test_requests_without_token_are_rejected(): void
    {
        $this->postJson('/api/v1/telemetry', ['pm2_5' => 10])
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->withDeviceToken('atm_wrong')->postJson('/api/v1/telemetry', ['pm2_5' => 10])->assertUnauthorized();
    }

    public function test_revoked_device_is_rejected(): void
    {
        $this->device->update(['revoked_at' => now()]);

        $this->withDeviceToken()->postJson('/api/v1/telemetry', ['pm2_5' => 10])->assertUnauthorized();
    }

    public function test_single_reading_is_stored_with_computed_aqi(): void
    {
        $this->withDeviceToken()
            ->withHeader('X-Firmware-Version', '1.2.0')
            ->postJson('/api/v1/telemetry', [
                'pm1_0' => 8.1,
                'pm2_5' => 35.4,
                'pm10' => 40,
                'temperature' => 21.5,
                'humidity' => 55,
                'rssi' => -61,
            ])
            ->assertStatus(202)
            ->assertJsonPath('accepted', 1)
            ->assertJsonPath('device.uuid', $this->device->uuid)
            ->assertJsonStructure(['server_time', 'report_interval_seconds']);

        $reading = SensorReading::sole();
        $this->assertSame(100, $reading->us_aqi);
        $this->assertSame($this->device->location_id, $reading->location_id);
        $this->assertSame(21.5, $reading->temperature);

        $this->device->refresh();
        $this->assertNotNull($this->device->last_seen_at);
        $this->assertSame('1.2.0', $this->device->firmware_version);
        $this->assertSame('online', $this->device->status());
    }

    public function test_batch_upload_is_idempotent(): void
    {
        $payload = [
            'firmware' => '1.0.0',
            'readings' => [
                ['recorded_at' => now()->subMinutes(2)->toIso8601String(), 'pm2_5' => 5],
                ['recorded_at' => now()->subMinute()->toIso8601String(), 'pm2_5' => 6],
            ],
        ];

        $this->withDeviceToken()->postJson('/api/v1/telemetry', $payload)->assertStatus(202)->assertJsonPath('accepted', 2);
        $this->withDeviceToken()->postJson('/api/v1/telemetry', $payload)->assertStatus(202);

        $this->assertSame(2, SensorReading::count());
    }

    public function test_out_of_range_values_are_rejected(): void
    {
        $this->withDeviceToken()
            ->postJson('/api/v1/telemetry', ['pm2_5' => -5, 'humidity' => 140])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['readings.0.pm2_5', 'readings.0.humidity']);
    }

    public function test_reading_without_metrics_is_rejected(): void
    {
        $this->withDeviceToken()->postJson('/api/v1/telemetry', ['readings' => [['recorded_at' => now()->toIso8601String()]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('readings.0');
    }

    public function test_future_and_stale_timestamps_are_rejected(): void
    {
        $this->withDeviceToken()
            ->postJson('/api/v1/telemetry', ['readings' => [
                ['recorded_at' => now()->addHour()->toIso8601String(), 'pm2_5' => 1],
                ['recorded_at' => now()->subDays(8)->toIso8601String(), 'pm2_5' => 1],
            ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['readings.0.recorded_at', 'readings.1.recorded_at']);
    }

    public function test_batch_size_is_limited(): void
    {
        $readings = array_fill(0, 101, ['pm2_5' => 1]);

        $this->withDeviceToken()->postJson('/api/v1/telemetry', ['readings' => $readings])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('readings');
    }

    public function test_device_endpoint_returns_config_and_records_heartbeat(): void
    {
        $this->withDeviceToken()->getJson('/api/v1/device')
            ->assertOk()
            ->assertJsonPath('device.name', $this->device->name)
            ->assertJsonPath('report_interval_seconds', 60);

        $this->assertNotNull($this->device->fresh()->last_seen_at);
    }

    public function test_telemetry_is_rate_limited_per_device(): void
    {
        config(['atmosmonitor.device_rate_limit' => 2]);

        $this->withDeviceToken()->getJson('/api/v1/device')->assertOk();
        $this->withDeviceToken()->getJson('/api/v1/device')->assertOk();
        $this->withDeviceToken()->getJson('/api/v1/device')->assertTooManyRequests();
    }
}
