<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDeviceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_devices_index_renders(): void
    {
        Device::factory()->count(2)->create();

        $this->get('/admin/devices')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Devices/Index')
                ->has('devices', 2)
                ->has('apiEndpoint'));
    }

    public function test_registering_a_device_reveals_a_working_token_once(): void
    {
        $location = Location::factory()->create();

        $response = $this->post('/admin/devices', ['name' => 'Rooftop', 'location_id' => $location->id]);

        $device = Device::sole();
        $response->assertRedirect(route('admin.devices.show', $device))->assertSessionHas('device_token');

        $token = session('device_token');
        $this->assertStringStartsWith('atm_', $token);
        $this->assertNotSame($token, $device->token_hash, 'Token must be stored hashed');
        $this->assertSame($location->id, $device->location_id);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/telemetry', ['pm2_5' => 10])
            ->assertStatus(202);
    }

    public function test_rotating_token_invalidates_the_old_one(): void
    {
        $device = Device::factory()->withToken('atm_old_token_value_aaaaaaaaaaaaaaaaaaaaaaa')->create();

        $this->post(route('admin.devices.rotate-token', $device))->assertSessionHas('device_token');
        $newToken = session('device_token');

        $this->withHeader('Authorization', 'Bearer atm_old_token_value_aaaaaaaaaaaaaaaaaaaaaaa')
            ->getJson('/api/v1/device')->assertUnauthorized();
        $this->withHeader('Authorization', "Bearer {$newToken}")
            ->getJson('/api/v1/device')->assertOk();
    }

    public function test_device_can_be_revoked(): void
    {
        $device = Device::factory()->create();

        $this->post(route('admin.devices.revoke', $device))->assertRedirect();

        $this->assertSame('revoked', $device->fresh()->status());
    }

    public function test_device_location_can_be_changed(): void
    {
        $device = Device::factory()->create();
        $location = Location::factory()->create();

        $this->patch(route('admin.devices.update', $device), ['location_id' => $location->id])->assertRedirect();

        $this->assertSame($location->id, $device->fresh()->location_id);
    }

    public function test_deleting_a_device_removes_its_readings(): void
    {
        $device = Device::factory()->create();
        SensorReading::factory()->for($device)->create();

        $this->delete(route('admin.devices.destroy', $device))->assertRedirect(route('admin.devices.index'));

        $this->assertModelMissing($device);
        $this->assertSame(0, SensorReading::count());
    }

    public function test_device_cli_provisioning(): void
    {
        $this->artisan('atmos:device:create', ['name' => 'CLI node'])->assertSuccessful();
        $this->artisan('atmos:device:create', ['name' => 'Bad', '--location' => 999])->assertFailed();

        $this->assertSame(1, Device::count());
    }
}
