<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalServiceApiTest extends TestCase
{
    use RefreshDatabase;

    private const SERVICE_TOKEN = 'internal-test-secret';

    private const DEVICE_TOKEN = 'atm_testtokentesttokentesttokentesttoken12';

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        config(['atmosmonitor.internal_token' => self::SERVICE_TOKEN]);

        $this->device = Device::factory()
            ->withToken(self::DEVICE_TOKEN)
            ->create(['location_id' => Location::factory(), 'last_seen_at' => null]);
    }

    private function asService(string $token = self::SERVICE_TOKEN): static
    {
        return $this->withHeader('Authorization', "Bearer {$token}");
    }

    public function test_requests_without_service_token_are_rejected(): void
    {
        $this->postJson('/api/internal/v1/devices/authenticate', ['token' => self::DEVICE_TOKEN])->assertUnauthorized();
        $this->asService('wrong')->postJson('/api/internal/v1/devices/authenticate', ['token' => self::DEVICE_TOKEN])->assertUnauthorized();
    }

    public function test_internal_api_is_disabled_when_no_service_token_is_configured(): void
    {
        config(['atmosmonitor.internal_token' => null]);

        $this->asService('')->postJson('/api/internal/v1/devices/authenticate', ['token' => self::DEVICE_TOKEN])->assertUnauthorized();
    }

    public function test_device_token_is_resolved_to_its_device(): void
    {
        $this->asService()
            ->postJson('/api/internal/v1/devices/authenticate', ['token' => self::DEVICE_TOKEN])
            ->assertOk()
            ->assertJsonPath('device.uuid', $this->device->uuid)
            ->assertJsonPath('device.location_id', $this->device->location_id)
            ->assertJsonPath('report_interval_seconds', 60);
    }

    public function test_unknown_or_revoked_device_tokens_are_not_resolved(): void
    {
        $this->asService()->postJson('/api/internal/v1/devices/authenticate', ['token' => 'atm_unknown'])->assertNotFound();

        $this->device->update(['revoked_at' => now()]);

        $this->asService()->postJson('/api/internal/v1/devices/authenticate', ['token' => self::DEVICE_TOKEN])->assertNotFound();
    }

    public function test_relayed_telemetry_is_stored_and_reports_peak_aqi(): void
    {
        $this->freezeSecond();

        $payload = [
            'firmware' => '2.0.0',
            'ip' => '203.0.113.7',
            'readings' => [
                ['recorded_at' => now()->subMinutes(2)->toIso8601String(), 'pm2_5' => 5],
                ['recorded_at' => now()->subMinute()->toIso8601String(), 'pm2_5' => 35.4],
            ],
        ];

        $this->asService()
            ->postJson("/api/internal/v1/devices/{$this->device->uuid}/telemetry", $payload)
            ->assertOk()
            ->assertJsonPath('accepted', 2)
            ->assertJsonPath('peak_us_aqi', 100)
            ->assertJsonPath('peak_recorded_at', now()->subMinute()->utc()->startOfSecond()->toIso8601ZuluString())
            ->assertJsonPath('device.location_name', $this->device->location->name);

        // Redelivery of the same queue message must not duplicate readings.
        $this->asService()->postJson("/api/internal/v1/devices/{$this->device->uuid}/telemetry", $payload)->assertOk();

        $this->assertSame(2, SensorReading::count());

        $this->device->refresh();
        $this->assertSame('203.0.113.7', $this->device->last_ip);
        $this->assertSame('2.0.0', $this->device->firmware_version);
    }

    public function test_relayed_telemetry_is_validated(): void
    {
        $this->asService()
            ->postJson("/api/internal/v1/devices/{$this->device->uuid}/telemetry", ['readings' => [['pm2_5' => -1]], 'ip' => 'not-an-ip'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['readings.0.pm2_5', 'ip']);
    }

    public function test_relayed_traffic_for_unknown_or_revoked_devices_is_permanently_rejected(): void
    {
        $this->asService()
            ->postJson('/api/internal/v1/devices/00000000-0000-0000-0000-000000000000/heartbeat')
            ->assertNotFound();

        $this->device->update(['revoked_at' => now()]);

        $this->asService()
            ->postJson("/api/internal/v1/devices/{$this->device->uuid}/telemetry", ['readings' => [['pm2_5' => 1]]])
            ->assertStatus(410);

        $this->assertSame(0, SensorReading::count());
    }

    public function test_heartbeat_marks_device_online(): void
    {
        $this->asService()
            ->postJson("/api/internal/v1/devices/{$this->device->uuid}/heartbeat", ['firmware' => '2.1.0'])
            ->assertNoContent();

        $this->device->refresh();
        $this->assertSame('online', $this->device->status());
        $this->assertSame('2.1.0', $this->device->firmware_version);
    }
}
