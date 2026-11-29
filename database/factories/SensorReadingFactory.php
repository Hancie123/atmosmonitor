<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\SensorReading;
use App\Services\Aqi\UsAqiCalculator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SensorReading>
 */
class SensorReadingFactory extends Factory
{
    protected $model = SensorReading::class;

    public function definition(): array
    {
        $pm25 = fake()->randomFloat(1, 2, 60);
        $pm10 = round($pm25 * fake()->randomFloat(2, 1.1, 1.8), 1);

        return [
            'device_id' => Device::factory(),
            'location_id' => null,
            'recorded_at' => now()->startOfMinute(),
            'pm1_0' => round($pm25 * 0.7, 1),
            'pm2_5' => $pm25,
            'pm10' => $pm10,
            'us_aqi' => (new UsAqiCalculator)->overall($pm25, $pm10),
            'temperature' => fake()->randomFloat(1, 12, 32),
            'humidity' => fake()->randomFloat(1, 30, 85),
            'rssi' => fake()->numberBetween(-85, -45),
        ];
    }
}
