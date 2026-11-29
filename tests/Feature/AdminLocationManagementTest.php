<?php

namespace Tests\Feature;

use App\Models\AirQualityReading;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\OpenMeteo;
use Tests\TestCase;

class AdminLocationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    private function kathmanduPayload(): array
    {
        return [
            'external_id' => 1283240,
            'name' => 'Kathmandu',
            'region' => 'Bagmati Province',
            'country' => 'Nepal',
            'country_code' => 'NP',
            'latitude' => 27.70169,
            'longitude' => 85.3206,
            'timezone' => 'Asia/Kathmandu',
        ];
    }

    public function test_dashboard_lists_tracked_locations_with_latest_reading(): void
    {
        $location = Location::factory()->favorite()->create(['name' => 'Kathmandu']);
        AirQualityReading::factory()->for($location)->create(['us_aqi' => 42, 'measured_at' => now()->subHour()]);
        AirQualityReading::factory()->for($location)->create(['us_aqi' => 155, 'measured_at' => now()]);

        $this->get('/admin/locations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Locations/Index')
                ->has('locations', 1)
                ->where('locations.0.name', 'Kathmandu')
                ->where('locations.0.latest_reading.us_aqi', 155)
                ->where('locations.0.latest_reading.category.key', 'unhealthy'));
    }

    public function test_search_returns_geocoded_locations(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(OpenMeteo::geocoding())]);

        $this->getJson('/admin/locations/search?q=Kathmandu')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Kathmandu')
            ->assertJsonPath('data.0.country_code', 'NP');
    }

    public function test_search_validates_query(): void
    {
        $this->getJson('/admin/locations/search?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_search_reports_provider_outage(): void
    {
        config(['atmosmonitor.provider.retries' => 0]);
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(null, 503)]);

        $this->getJson('/admin/locations/search?q=Kathmandu')->assertStatus(503);
    }

    public function test_tracking_a_location_persists_it_with_readings(): void
    {
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(OpenMeteo::airQuality(122))]);

        $response = $this->post('/admin/locations', $this->kathmanduPayload());

        $location = Location::sole();
        $response->assertRedirect(route('admin.locations.show', $location))->assertSessionHas('success');

        $this->assertSame('Kathmandu', $location->name);
        $this->assertNotNull($location->last_synced_at);
        $this->assertSame(6, $location->readings()->count());
        $this->assertSame(122, $location->latestReading->us_aqi);
    }

    public function test_tracking_the_same_coordinates_twice_does_not_duplicate(): void
    {
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(OpenMeteo::airQuality())]);

        $this->post('/admin/locations', $this->kathmanduPayload());
        $this->post('/admin/locations', $this->kathmanduPayload());

        $this->assertSame(1, Location::count());
        Http::assertSentCount(1);
    }

    public function test_provider_failure_leaves_no_partial_state(): void
    {
        config(['atmosmonitor.provider.retries' => 0]);
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(null, 500)]);

        $this->from('/admin/locations')->post('/admin/locations', $this->kathmanduPayload())
            ->assertRedirect('/admin/locations')
            ->assertSessionHas('error');

        $this->assertSame(0, Location::count());
    }

    public function test_store_validates_coordinates(): void
    {
        $this->post('/admin/locations', [...$this->kathmanduPayload(), 'latitude' => 123])
            ->assertSessionHasErrors('latitude');
    }

    public function test_show_page_renders_history_and_defers_forecast(): void
    {
        $location = Location::factory()->create();
        AirQualityReading::factory()->for($location)->count(1)->create();

        $this->get(route('admin.locations.show', $location))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Locations/Show')
                ->where('location.id', $location->id)
                ->has('history', 1)
                ->missing('forecast'));
    }

    public function test_refresh_upserts_readings_idempotently(): void
    {
        Http::fake(['air-quality-api.open-meteo.com/*' => Http::response(OpenMeteo::airQuality())]);
        $location = Location::factory()->create();

        $this->post(route('admin.locations.refresh', $location))->assertSessionHas('success');
        $this->post(route('admin.locations.refresh', $location))->assertSessionHas('success');

        $this->assertSame(6, $location->readings()->count());
    }

    public function test_favorite_can_be_toggled(): void
    {
        $location = Location::factory()->create(['is_favorite' => false]);

        $this->patch(route('admin.locations.favorite', $location))->assertRedirect();

        $this->assertTrue($location->fresh()->is_favorite);
    }

    public function test_untracking_removes_location_and_readings(): void
    {
        $location = Location::factory()->create();
        AirQualityReading::factory()->for($location)->create();

        $this->delete(route('admin.locations.destroy', $location))->assertRedirect(route('admin.locations.index'));

        $this->assertModelMissing($location);
        $this->assertSame(0, AirQualityReading::count());
    }
}
