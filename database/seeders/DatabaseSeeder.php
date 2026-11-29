<?php

namespace Database\Seeders;

use App\Models\AirQualityReading;
use App\Models\Device;
use App\Models\Location;
use App\Models\SensorReading;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds demo data for local development (no network access required).
 * For live data, track a location in the admin panel or run `php artisan atmos:sync`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Local-only admin. In other environments use: php artisan atmos:admin
        if (app()->environment('local')) {
            User::query()->updateOrCreate(
                ['email' => 'admin@atmosmonitor.test'],
                ['name' => 'Administrator', 'password' => 'password', 'email_verified_at' => now()],
            );
        }

        $cities = [
            ['name' => 'Kathmandu', 'region' => 'Bagmati Province', 'country' => 'Nepal', 'country_code' => 'NP', 'latitude' => 27.70169, 'longitude' => 85.3206, 'timezone' => 'Asia/Kathmandu', 'is_favorite' => true],
            ['name' => 'London', 'region' => 'England', 'country' => 'United Kingdom', 'country_code' => 'GB', 'latitude' => 51.50853, 'longitude' => -0.12574, 'timezone' => 'Europe/London'],
            ['name' => 'New Delhi', 'region' => 'Delhi', 'country' => 'India', 'country_code' => 'IN', 'latitude' => 28.63576, 'longitude' => 77.22445, 'timezone' => 'Asia/Kolkata'],
        ];

        foreach ($cities as $city) {
            $location = Location::query()->firstOrCreate(
                ['latitude' => $city['latitude'], 'longitude' => $city['longitude']],
                Location::factory()->raw($city),
            );

            foreach (range(23, 0) as $hoursAgo) {
                $key = ['location_id' => $location->id, 'measured_at' => now()->utc()->startOfHour()->subHours($hoursAgo)];
                AirQualityReading::query()->firstOrCreate($key, AirQualityReading::factory()->raw($key));
            }
        }

        // Demo ESP32 at the first location with 2 hours of 5-minute telemetry.
        $kathmandu = Location::query()->where('name', 'Kathmandu')->first();

        if ($kathmandu && ! Device::query()->where('name', 'ESP32 Demo Node')->exists()) {
            $device = Device::factory()->create(['name' => 'ESP32 Demo Node', 'location_id' => $kathmandu->id]);

            foreach (range(24, 0) as $step) {
                SensorReading::factory()->create([
                    'device_id' => $device->id,
                    'location_id' => $kathmandu->id,
                    'recorded_at' => now()->utc()->startOfMinute()->subMinutes($step * 5),
                ]);
            }
        }
    }
}
