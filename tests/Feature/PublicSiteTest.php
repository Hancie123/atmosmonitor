<?php

namespace Tests\Feature;

use App\Models\AirQualityReading;
use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_home_page_lists_locations_without_authentication(): void
    {
        $location = Location::factory()->create(['name' => 'Kathmandu']);
        AirQualityReading::factory()->for($location)->create(['us_aqi' => 88]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Site/Home')
                ->where('locations.0.name', 'Kathmandu')
                ->where('locations.0.latest_reading.us_aqi', 88)
                ->has('network.sensors_online'));
    }

    public function test_public_location_page_includes_sensor_data(): void
    {
        $location = Location::factory()->create();
        $device = Device::factory()->create(['location_id' => $location->id]);
        SensorReading::factory()->for($device)->create(['location_id' => $location->id, 'pm2_5' => 12.0, 'pm10' => 20.0, 'us_aqi' => 57]);

        $this->get("/air-quality/{$location->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Site/Location')
                ->where('location.latest_sensor_reading.us_aqi', 57)
                ->has('sensorHistory', 1));
    }

    public function test_public_site_exposes_no_admin_actions(): void
    {
        $location = Location::factory()->create();

        $this->post('/admin/locations', [])->assertRedirect('/admin/login');
        $this->delete("/admin/locations/{$location->id}")->assertRedirect('/admin/login');
        $this->assertModelExists($location);
    }
}
